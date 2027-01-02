<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Privacy\Actions\PurgeExpiredData;
use App\Modules\Privacy\Jobs\SendPurgeNotice;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

/**
 * Lance la purge et renvoie le nombre d'emails partis depuis le debut du test.
 */
function purge(): int
{
    app(PurgeExpiredData::class)->handle();

    return count(Mail::mailer('array')->getSymfonyTransport()->messages());
}

beforeEach(function (): void {
    $this->travelTo('2027-06-01 10:00:00');
    $this->user = User::factory()->create(['email' => 'alice@example.com']);
    $this->event = Event::factory()->withMember($this->user)
        ->create(['name' => 'EVG de Bob', 'starts_at' => '2026-07-10 10:00:00', 'ends_at' => '2026-07-12 10:00:00']);
});

it('avertit, puis supprime trente jours plus tard au plus tot', function (): void {
    expect(purge())->toBe(0);
    $this->travelTo('2027-06-13 10:00:00');
    expect(purge())->toBe(1)->and(purge())->toBe(1);

    $email = Mail::mailer('array')->getSymfonyTransport()->messages()[0]->getOriginalMessage();
    expect($email->getTo()[0]->getAddress())->toBe('alice@example.com')
        ->and($email->getTextBody())->toContain('EVG de Bob', '13 juillet 2027', "/evenements/{$this->event->id}/modifier");

    $this->travelTo('2027-07-13 09:00:00');
    purge();
    expect($this->event->fresh())->not->toBeNull();
    $this->travelTo('2027-07-13 10:00:00');
    purge();
    expect($this->event->fresh())->toBeNull()
        ->and(AuditLog::firstWhere('action', AuditAction::EventDeleted))->user_id->toBeNull();
});

it('ne supprime jamais sans avertissement, meme tres en retard', function (): void {
    $this->travelTo('2030-01-01 10:00:00');
    expect(purge())->toBe(1)->and($this->event->fresh())->not->toBeNull();
    $this->travel(29)->days();
    purge();
    expect($this->event->fresh())->not->toBeNull();
    $this->travel(1)->days();
    purge();
    expect($this->event->fresh())->toBeNull();
});

it('ne fait pas courir le delai si l\'email ne part pas', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    expect(fn () => SendPurgeNotice::dispatchSync($this->event))->toThrow(TransportException::class)
        ->and($this->event->fresh()?->purge_notified_at)->toBeNull();
});

it('renonce si l\'evenement est prolonge ou reporte apres l\'avertissement', function (Closure $change): void {
    $this->travelTo('2027-07-01 10:00:00');
    expect(purge())->toBe(1);
    $change->call($this);
    $this->travelTo('2027-09-01 10:00:00');
    expect(purge())->toBe(1)->and($this->event->fresh())->not->toBeNull()->purge_notified_at->toBeNull();
})->with([
    'prolonge' => [fn () => $this->actingAs($this->user)->putJson("/api/v1/events/{$this->event->id}/retention")
        ->assertOk()->assertJsonPath('data.retained_until', '2028-06-30T10:00:00Z')],
    'reporte' => [fn () => $this->event->update(['starts_at' => '2027-10-01 10:00:00', 'ends_at' => null])],
]);

it('compte depuis la derniere modification pour un evenement sans date', function (): void {
    $this->event->update(['starts_at' => null, 'ends_at' => null]);
    $this->travel(330)->days();
    expect(purge())->toBe(0);
    $this->travel(6)->days();
    expect(purge())->toBe(1);
    $this->travel(30)->days();
    purge();
    expect($this->event->fresh())->toBeNull();
});

it('peut etre desactivee', function (): void {
    config(['evg.event_retention_days' => 0]);
    $this->travelTo('2040-01-01');
    expect(purge())->toBe(0)->and($this->event->fresh())->not->toBeNull()
        ->and($this->event->retainedUntil())->toBeNull();
});

it('reserve la prolongation a l\'organisateur principal', function (): void {
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer, 'permissions' => ['details']]);
    $this->putJson("/api/v1/events/{$this->event->id}/retention")->assertForbidden();
});

it('efface les comptes jamais actives, et eux seuls', function (): void {
    User::factory()->unverified()->create(['name' => 'Ancien', 'created_at' => now()->subDays(31)]);
    User::factory()->unverified()->create(['name' => 'Recent', 'created_at' => now()->subDays(29)]);
    User::factory()->create(['name' => 'Actif', 'created_at' => now()->subYears(3)]);
    purge();
    expect(User::orderBy('name')->whereKeyNot($this->user->id)->pluck('name')->all())->toBe(['Actif', 'Recent']);
});
