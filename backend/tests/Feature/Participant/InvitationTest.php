<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Jobs\SendInvitation;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;

/**
 * Emails envoyes pendant le test.
 *
 * @return list<Email>
 */
function sentEmails(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->map->getOriginalMessage()->all();
}

beforeEach(function (): void {
    $this->user = User::factory()->create(['name' => 'Alice']);
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['name' => 'EVG de Bob']);
    $this->url = "/api/v1/events/{$this->event->id}/invitations";
    $this->zoe = Participant::factory()->for($this->event)->create(['display_name' => 'Zoe', 'email' => 'zoe@example.com']);
});

it('envoie un lien prive qui fonctionne et en garde la trace', function (): void {
    $this->postJson($this->url, ['participant_ids' => [$this->zoe->id]])->assertStatus(202);

    $email = sentEmails()[0];
    preg_match('~/i#([0-9a-f]{64})~', (string) $email->getTextBody(), $match);

    expect(sentEmails())->toHaveCount(1)
        ->and($email->getTo()[0]->getAddress())->toBe('zoe@example.com')
        ->and($email->getSubject())->toBe('Invitation : EVG de Bob')
        ->and($email->getTextBody())->toContain('Alice', 'EVG de Bob')
        ->and(AccessToken::sole())->participant_id->toBe($this->zoe->id)->token_hash->toBe(AccessToken::hash($match[1]))
        ->and($this->zoe->fresh())->invitation_status->toBe(InvitationStatus::Sent)->invitation_sent_at->not->toBeNull();
});

it('neutralise les liens caches dans les noms', function (): void {
    $trap = '[Gagnez](https://pirate.example) <b>x</b> & co';
    $this->event->update(['name' => $trap]);
    $this->user->update(['name' => $trap]);
    $this->zoe->update(['display_name' => $trap]);

    $this->postJson($this->url, ['participant_ids' => [$this->zoe->id]])->assertStatus(202);

    expect(sentEmails()[0]->getHtmlBody())->not->toContain('href="https://pirate.example', '<b>x</b>')
        ->and(sentEmails()[0]->getTextBody())->toContain("Salut $trap !");
});

it('signale un echec d\'envoi et revoque le lien jamais parti', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    $this->zoe->update(['invitation_status' => InvitationStatus::Sending]);

    expect(fn () => SendInvitation::dispatchSync($this->zoe, $this->user))->toThrow(TransportException::class)
        ->and($this->zoe->fresh()?->invitation_status)->toBe(InvitationStatus::Failed)
        ->and(AccessToken::usable()->count())->toBe(0);
    $this->getJson("/api/v1/events/{$this->event->id}/participants/{$this->zoe->id}")
        ->assertJsonPath('data.invitation_status', 'failed');
});

it('ne met aucun jeton dans la file d\'attente', function (): void {
    Queue::fake();

    $this->postJson($this->url, ['participant_ids' => [$this->zoe->id]])->assertStatus(202);

    Queue::assertPushed(SendInvitation::class, 1);
    expect(AccessToken::count())->toBe(0)
        ->and($this->zoe->fresh()?->invitation_status)->toBe(InvitationStatus::Sending);
});

it('n\'envoie rien si la situation a change entre la demande et l\'envoi', function (array $change, ?InvitationStatus $status): void {
    $this->zoe->update(['invitation_status' => InvitationStatus::Sending, ...$change]);

    SendInvitation::dispatchSync($this->zoe, $this->user);

    expect(sentEmails())->toBe([])
        ->and(AccessToken::count())->toBe(0)
        ->and($this->zoe->fresh()?->invitation_status)->toBe($status);
})->with([
    'designe futur marie' => [['is_honoree' => true], null],
    'adresse retiree' => [['email' => null], null],
    'deja envoyee' => [['invitation_status' => InvitationStatus::Sent], InvitationStatus::Sent],
]);

it('refuse toute la liste si un participant ne peut pas etre invite', function (Closure $other): void {
    $this->postJson($this->url, ['participant_ids' => [$this->zoe->id, $other->call($this)->id]])
        ->assertJsonValidationErrors('participant_ids');

    expect(sentEmails())->toBe([]);
})->with([
    'sans adresse' => [fn () => Participant::factory()->for($this->event)->create()],
    'futur marie' => [fn () => Participant::factory()->for($this->event)->create(['email' => 'bob@example.com', 'is_honoree' => true])],
    'organisateur' => [fn () => Participant::factory()->for($this->event)->create(['email' => 'a@example.com', 'user_id' => $this->user->id])],
    'autre evenement' => [fn () => Participant::factory()->for(Event::factory()->withMember($this->user))->create(['email' => 'x@example.com'])],
]);

it('refuse une liste invalide', function (mixed $ids): void {
    $this->postJson($this->url, ['participant_ids' => $ids])->assertUnprocessable();
})->with([
    'vide' => [[]],
    'texte' => ['x'],
    'identifiant invalide' => [['x']],
    'tableau associatif' => [['a' => '0190a3c4-0000-7000-8000-000000000000']],
]);

it('limite les envois par organisateur et par destinataire', function (string $limit): void {
    config([$limit => 1]);
    $body = ['participant_ids' => [$this->zoe->id]];

    $this->postJson($this->url, $body)->assertStatus(202);
    $this->postJson($this->url, $body)->assertTooManyRequests()->assertJsonPath('message', __('participant.too_many_invitations'));

    expect(sentEmails())->toHaveCount(1);
})->with(['evg.invitations_per_day', 'evg.invitations_per_recipient_per_day']);

it('interdit l\'envoi a un co-organisateur', function (): void {
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);

    $this->postJson($this->url, ['participant_ids' => [$this->zoe->id]])->assertForbidden();
});

it('oublie le suivi quand l\'adresse est corrigee', function (): void {
    $this->zoe->update(['invitation_status' => InvitationStatus::Sent, 'invitation_sent_at' => now()]);

    $this->patchJson("/api/v1/events/{$this->event->id}/participants/{$this->zoe->id}", ['email' => 'zoe2@example.com'])
        ->assertOk()
        ->assertJsonPath('data.invitation_status', null)
        ->assertJsonPath('data.invitation_sent_at', null);
});
