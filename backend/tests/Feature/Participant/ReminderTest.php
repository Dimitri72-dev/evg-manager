<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Enums\ReminderKind;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Jobs\SendReminder;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Mail\UnsubscribeToken;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;

/**
 * Lance les rappels et renvoie tous les emails partis depuis le debut du test.
 *
 * @return list<Email>
 */
function remind(): array
{
    test()->artisan('evg:reminders')->assertSuccessful();

    return Mail::mailer('array')->getSymfonyTransport()->messages()->map->getOriginalMessage()->all();
}

beforeEach(function (): void {
    // 14 h a Paris.
    $this->travelTo('2027-03-01 13:00:00');
    $this->user = User::factory()->create();
    $this->event = Event::factory()->withMember($this->user)
        ->create(['name' => 'EVG de Bob', 'starts_at' => '2027-06-12 07:00:00', 'reminders_enabled' => true]);
    $this->zoe = Participant::factory()->for($this->event)->withToken('jeton')->create([
        'display_name' => 'Zoe', 'email' => 'zoe@example.com',
        'invitation_status' => InvitationStatus::Sent, 'invitation_sent_at' => now()->subDays(7),
    ]);
});

it('relance deux fois au plus, a une semaine d\'intervalle', function (): void {
    expect(remind())->toHaveCount(1)->and(remind())->toHaveCount(1);
    $this->travel(6)->days();
    expect(remind())->toHaveCount(1);
    $this->travel(1)->days();
    expect(remind())->toHaveCount(2);
    $this->travel(30)->days();
    expect(remind())->toHaveCount(2);
});

it('envoie un lien qui fonctionne et de quoi se desinscrire', function (): void {
    $email = remind()[0];
    $text = (string) $email->getTextBody();
    preg_match('~/i#([0-9a-f]{64})~', $text, $link);
    preg_match('~/desinscription#([0-9a-f.\-]+)~', $text, $token);

    expect($email->getSubject())->toBe('Tu viens ? EVG de Bob')
        ->and($text)->toContain('samedi 12 juin 2027 à 09:00')
        ->and($email->getHtmlBody())->toContain('/desinscription#'.$token[1])
        ->and(AccessToken::usable()->where('token_hash', AccessToken::hash($link[1]))->exists())->toBeTrue()
        ->and($email->getHeaders()->get('List-Unsubscribe-Post')?->getBodyAsString())->toBe('List-Unsubscribe=One-Click')
        ->and($email->getHeaders()->get('List-Unsubscribe')?->getBodyAsString())->toContain('/api/v1/reminders/unsubscribe/'.$token[1]);

    $this->getJson('/api/v1/reminders/unsubscribe/'.$token[1])->assertStatus(405);
    $this->post('/api/v1/reminders/unsubscribe/'.$token[1], ['List-Unsubscribe' => 'One-Click'])->assertNoContent();
    $this->travel(8)->days();
    expect(remind())->toHaveCount(1);
});

it('n\'ecrit pas a qui ne doit rien recevoir', function (Closure $change): void {
    $change->call($this);

    expect(remind())->toBe([]);
})->with([
    'rappels desactives' => [fn () => $this->event->update(['reminders_enabled' => false])],
    'desinscrit' => [fn () => $this->zoe->update(['accepts_reminders' => false])],
    'futur marie' => [fn () => $this->zoe->update(['is_honoree' => true])],
    'organisateur' => [fn () => $this->zoe->update(['user_id' => $this->user->id])],
    'a refuse' => [fn () => $this->zoe->update(['status' => ParticipantStatus::Declined])],
    'confirme, trop tot' => [fn () => $this->zoe->update(['status' => ParticipantStatus::Confirmed])],
    'sans adresse' => [fn () => $this->zoe->update(['email' => null])],
    'jamais invite par email' => [fn () => $this->zoe->update(['invitation_status' => null])],
    'invitation recente' => [fn () => $this->zoe->update(['invitation_sent_at' => now()->subDays(6)])],
    'acces revoque' => [fn () => AccessToken::query()->update(['revoked_at' => now()])],
    'evenement sans date' => [fn () => $this->event->update(['starts_at' => null])],
    'evenement commence' => [fn () => $this->event->update(['starts_at' => now()->subHour()])],
    'organisateur desactive' => [fn () => $this->user->forceFill(['disabled_at' => now()])->save()],
    'nuit au lieu de l\'evenement' => [fn () => $this->event->update(['timezone' => 'Asia/Tokyo'])],
]);

it('annonce l\'evenement une fois aux confirmes, puis de nouveau s\'il est reporte', function (): void {
    $this->zoe->update(['status' => ParticipantStatus::Confirmed]);
    $this->event->update(['starts_at' => now()->addDays(4)]);
    expect(remind())->toBe([]);

    $this->travel(1)->days();
    expect(remind())->toHaveCount(1)->and(remind()[0]->getSubject())->toBe('C\'est bientôt : EVG de Bob');
    $this->travel(2)->days();
    expect(remind())->toHaveCount(1);

    $this->event->update(['starts_at' => now()->addDays(2)]);
    expect(remind())->toHaveCount(2);
});

it('n\'envoie aucun lien a une adresse saisie par le participant', function (): void {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->zoe->update(['status' => ParticipantStatus::Confirmed]);
    $this->event->update(['starts_at' => now()->addDays(2)]);
    $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton')
        ->patchJson('/api/v1/guest/me', ['email' => 'autre@example.com'])->assertOk();

    $email = remind()[0];
    expect($email->getTo()[0]->getAddress())->toBe('autre@example.com')
        ->and($email->getTextBody())->not->toContain('/i#')
        ->and(AccessToken::count())->toBe(1);
});

it('limite a un rappel par jour et par adresse, tous evenements confondus', function (): void {
    $other = Event::factory()->withMember($this->user)->create(['starts_at' => now()->addMonth(), 'reminders_enabled' => true]);
    Participant::factory()->for($other)->withToken('autre')->create([
        'email' => 'ZOE@example.com', 'invitation_status' => InvitationStatus::Sent, 'invitation_sent_at' => now()->subDays(8),
    ]);

    expect(remind())->toHaveCount(1);
    $this->travel(1)->days();
    expect(remind())->toHaveCount(2);
});

it('revoque le lien d\'un rappel jamais parti', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

    expect(fn () => SendReminder::dispatchSync($this->zoe, ReminderKind::Rsvp))->toThrow(TransportException::class)
        ->and(AccessToken::count())->toBe(2)
        ->and(AccessToken::usable()->count())->toBe(1);
});

it('renonce si la situation change avant l\'envoi', function (): void {
    $this->zoe->update(['status' => ParticipantStatus::Declined]);
    SendReminder::dispatchSync($this->zoe, ReminderKind::Rsvp);

    expect(Mail::mailer('array')->getSymfonyTransport()->messages())->toBeEmpty();
});

it('refuse un jeton de desinscription falsifie, et tait une fiche supprimee', function (): void {
    $token = UnsubscribeToken::for($this->zoe->id);
    foreach ([$this->zoe->id, $token.'0', 'x.y', str_replace($this->zoe->id, $this->event->id, $token)] as $forged) {
        $this->postJson('/api/v1/reminders/unsubscribe/'.$forged)->assertNotFound();
    }
    expect($this->zoe->fresh()?->accepts_reminders)->toBeTrue();

    $this->zoe->delete();
    $this->postJson('/api/v1/reminders/unsubscribe/'.$token)->assertNoContent();
});

it('laisse le participant seul juge de ses rappels', function (): void {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');
    $this->patchJson('/api/v1/guest/me', ['accepts_reminders' => false])->assertJsonPath('data.participant.accepts_reminders', false);

    $this->actingAs($this->user)->patchJson("/api/v1/events/{$this->event->id}/participants/{$this->zoe->id}", ['accepts_reminders' => true])->assertOk();
    expect($this->zoe->fresh()?->accepts_reminders)->toBeFalse();

    $this->zoe->update(['is_honoree' => true]);
    $this->getJson('/api/v1/guest/session')->assertJsonMissingPath('data.participant.accepts_reminders');
});

it('reserve le reglage a la gestion des participants', function (): void {
    $url = "/api/v1/events/{$this->event->id}/reminders";
    $this->actingAs($this->user)->putJson($url, ['enabled' => false])->assertNoContent();
    $this->getJson("/api/v1/events/{$this->event->id}")->assertJsonPath('data.reminders_enabled', false);
    $this->putJson($url, [])->assertJsonValidationErrors('enabled');

    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);
    $this->putJson($url, ['enabled' => true])->assertForbidden();
});
