<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Queries\EventDashboard;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Carbon\CarbonImmutable;

/**
 * Ajoute des participants sans compte.
 */
function addParticipants(Event $event, ParticipantStatus $status, int $count): void
{
    foreach (range(1, $count) as $index) {
        Participant::create(['event_id' => $event->id, 'display_name' => "$status->value $index", 'status' => $status]);
    }
}

it('affiche un evenement vide sans erreur', function (): void {
    $this->actingAs(User::factory()->create());
    $id = $this->postJson('/api/v1/events', ['name' => 'EVG'])->json('data.id');

    $this->getJson("/api/v1/events/$id/dashboard")->assertOk()->assertExactJson(['data' => [
        'countdown' => ['state' => 'undated', 'days' => null],
        'participants' => ['total' => 1, 'invited' => 0, 'pending' => 0, 'confirmed' => 1, 'declined' => 0],
        'join_requests' => 0,
        'finances' => ['planned_cents' => 0, 'spent_cents' => 0, 'contributions_due_cents' => 0, 'contributions_paid_cents' => 0],
        'tasks' => ['total' => 0, 'open' => 0, 'overdue' => 0, 'urgent' => []],
        'checklist' => [
            ['key' => 'date', 'done' => false],
            ['key' => 'location', 'done' => false],
            ['key' => 'participants', 'done' => false],
            ['key' => 'planning', 'done' => false],
            ['key' => 'practical_info', 'done' => false],
        ],
    ]]);
});

it('compte les participants de cet evenement seulement', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->withMember($user, EventRole::CoOrganizer)->create(['location' => 'Annecy']);
    addParticipants($event, ParticipantStatus::Confirmed, 3);
    addParticipants($event, ParticipantStatus::Invited, 2);
    addParticipants($event, ParticipantStatus::Declined, 1);
    addParticipants(Event::factory()->create(), ParticipantStatus::Confirmed, 4);

    $this->actingAs($user)->getJson("/api/v1/events/$event->id/dashboard")
        ->assertJsonPath('data.participants', ['total' => 6, 'invited' => 2, 'pending' => 0, 'confirmed' => 3, 'declined' => 1])
        ->assertJsonPath('data.checklist.1.done', true)
        ->assertJsonPath('data.checklist.2.done', true);
});

it('compte les jours dans le calendrier du lieu', function (string $now, ?string $end, string $state, ?int $days): void {
    $event = Event::factory()->make([
        'timezone' => 'Europe/Paris',
        // 27 mars 2027 a 09h00 a Paris ; l'heure change dans la nuit du 27 au 28.
        'starts_at' => '2027-03-27 08:00',
        'ends_at' => $end,
    ]);

    expect(app(EventDashboard::class)->countdown($event, CarbonImmutable::parse($now, 'Europe/Paris')->utc()))
        ->toBe(['state' => $state, 'days' => $days]);
})->with([
    'un mois avant' => ['2027-02-27 12:00', null, 'upcoming', 28],
    'la veille a 23h30' => ['2027-03-26 23:30', null, 'upcoming', 1],
    'le jour meme, avant l\'heure' => ['2027-03-27 07:00', null, 'upcoming', 0],
    'pendant, sans date de fin' => ['2027-03-27 23:00', null, 'ongoing', null],
    'le lendemain, sans date de fin' => ['2027-03-28 00:30', null, 'past', null],
    'le lendemain, avec date de fin' => ['2027-03-28 12:00', '2027-03-28 16:00', 'ongoing', null],
    'apres la fin' => ['2027-03-28 18:01', '2027-03-28 16:00', 'past', null],
]);

it('compte juste au passage a l\'heure d\'ete', function (): void {
    $event = Event::factory()->make(['starts_at' => '2027-03-30 07:00']);
    $now = CarbonImmutable::parse('2027-03-27 10:00', 'Europe/Paris')->utc();

    expect(app(EventDashboard::class)->countdown($event, $now)['days'])->toBe(3);
});
