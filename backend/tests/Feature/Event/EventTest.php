<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->user = User::factory()->create(['name' => 'Alice']);
    $this->actingAs($this->user);
});

it('cree un evenement dont l\'auteur est organisateur et participant', function (): void {
    $response = $this->postJson('/api/v1/events', ['name' => 'EVG de Bob'])
        ->assertCreated()
        ->assertJsonPath('data.role', 'owner')
        ->assertJsonPath('data.can', ['update' => true, 'manage_participants' => true, 'manage_program' => true, 'manage_logistics' => true, 'manage_finances' => true, 'manage_members' => true, 'delete' => true])
        ->assertJsonPath('data.currency', 'EUR')
        ->assertJsonPath('data.starts_at', null);

    expect(Participant::sole())
        ->event_id->toBe($response->json('data.id'))
        ->display_name->toBe('Alice')
        ->status->toBe(ParticipantStatus::Confirmed)
        ->and(AuditLog::sole())->action->toBe(AuditAction::EventCreated)->event_id->toBe($response->json('data.id'));
});

it('interprete les dates dans le fuseau de l\'evenement', function (string $timezone, string $local, string $utc): void {
    $this->postJson('/api/v1/events', ['name' => 'EVG', 'timezone' => $timezone, 'starts_at' => $local, 'ends_at' => null])
        ->assertCreated()
        ->assertJsonPath('data.starts_at', $utc);
})->with([
    'Paris en ete' => ['Europe/Paris', '2027-06-12T09:00', '2027-06-12T07:00:00Z'],
    'Paris en hiver' => ['Europe/Paris', '2027-01-16T09:00', '2027-01-16T08:00:00Z'],
    'Londres' => ['Europe/London', '2027-06-12T09:00', '2027-06-12T08:00:00Z'],
]);

it('refuse des donnees invalides', function (array $data, string $field): void {
    $this->postJson('/api/v1/events', ['name' => 'EVG', ...$data])->assertJsonValidationErrors($field);
    expect(Event::count())->toBe(0);
})->with([
    'nom vide' => [['name' => ''], 'name'],
    'nom de type inattendu' => [['name' => ['x']], 'name'],
    'fin avant debut' => [['starts_at' => '2027-06-12T09:00', 'ends_at' => '2027-06-12T08:59'], 'ends_at'],
    'fin sans debut' => [['starts_at' => null, 'ends_at' => '2027-06-12T09:00'], 'starts_at'],
    'date avec decalage' => [['starts_at' => '2027-06-12T09:00:00Z', 'ends_at' => null], 'starts_at'],
    'date de type inattendu' => [['starts_at' => ['x'], 'ends_at' => null], 'starts_at'],
    'fuseau inconnu' => [['timezone' => 'Mars/Olympus', 'starts_at' => null, 'ends_at' => null], 'timezone'],
    // Le changement d'heure rend 02h30 inexistant : 02h30 devient 03h30, apres 03h10.
    'ordre inverse par le changement d\'heure' => [['starts_at' => '2027-03-28T02:30', 'ends_at' => '2027-03-28T03:10'], 'ends_at'],
]);

it('ne liste que ses propres evenements, sans date d\'abord', function (): void {
    $old = Event::factory()->withMember($this->user)->create(['starts_at' => '2026-01-01 10:00']);
    $next = Event::factory()->withMember($this->user, EventRole::CoOrganizer)->create(['starts_at' => '2027-06-01 10:00']);
    $undated = Event::factory()->withMember($this->user)->create();
    Event::factory()->withMember(User::factory()->create())->create();

    $response = $this->getJson('/api/v1/events')->assertOk()->assertJsonPath('meta.total', 3);

    expect($response->json('data.*.id'))->toBe([$undated->id, $next->id, $old->id])
        ->and($response->json('data.*.role'))->toBe(['owner', 'co_organizer', 'owner']);
});

it('modifie seulement les champs envoyes', function (): void {
    $event = Event::factory()->withMember($this->user)->create(['location' => 'Lyon', 'starts_at' => '2027-06-12 07:00']);

    $this->patchJson("/api/v1/events/$event->id", ['name' => 'Nouveau nom'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nouveau nom')
        ->assertJsonPath('data.location', 'Lyon')
        ->assertJsonPath('data.starts_at', '2027-06-12T07:00:00Z');
    $this->patchJson("/api/v1/events/$event->id", ['name' => ''])->assertJsonValidationErrors('name');
    // Changer le fuseau sans renvoyer les dates les decalerait en silence.
    $this->patchJson("/api/v1/events/$event->id", ['timezone' => 'Europe/London'])->assertJsonValidationErrors('starts_at');
});

it('limite un co-organisateur a la consultation', function (): void {
    $event = Event::factory()->withMember($this->user, EventRole::CoOrganizer)->create();

    $this->getJson("/api/v1/events/$event->id")->assertOk()->assertJsonPath('data.can', ['update' => false, 'manage_participants' => false, 'manage_program' => false, 'manage_logistics' => false, 'manage_finances' => false, 'manage_members' => false, 'delete' => false]);
    $this->patchJson("/api/v1/events/$event->id", ['name' => 'Pirate'])->assertForbidden();
    $this->deleteJson("/api/v1/events/$event->id", ['name' => $event->name])->assertForbidden();
});

it('supprime l\'evenement et ses donnees apres confirmation du nom', function (): void {
    $id = $this->postJson('/api/v1/events', ['name' => 'EVG de Bob'])->json('data.id');

    $this->deleteJson("/api/v1/events/$id", ['name' => 'EVG de Bo'])->assertJsonValidationErrors('name');
    $this->deleteJson("/api/v1/events/$id", ['name' => 'EVG de Bob'])->assertNoContent();

    expect(Event::count())->toBe(0)->and(EventMember::count())->toBe(0)->and(Participant::count())->toBe(0)
        ->and(AuditLog::firstWhere('action', AuditAction::EventDeleted))->subject_id->toBe($id)->event_id->toBeNull();
});

it('garantit en base un seul organisateur principal', function (): void {
    $event = Event::factory()->withMember($this->user)->create();

    DB::transaction(fn () => $event->members()->create(['user_id' => User::factory()->create()->id, 'role' => EventRole::Owner]));
})->throws(QueryException::class, 'event_members_single_owner');

describe('suppression du compte', function (): void {
    beforeEach(function (): void {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173')->actingAs($this->user, 'web');
    });

    it('est refusee tant que l\'utilisateur est organisateur principal, sans le deconnecter', function (): void {
        Event::factory()->withMember($this->user)->create();

        $this->deleteJson('/api/v1/users/me', ['password' => 'password'])->assertConflict();

        $this->assertAuthenticated('web');
        expect($this->user->fresh())->not->toBeNull();
    });

    it('retire le co-organisateur et detache sa fiche participant', function (): void {
        $event = Event::factory()->withMember(User::factory()->create())->withMember($this->user, EventRole::CoOrganizer)->create();
        $participant = Participant::create([
            'event_id' => $event->id, 'user_id' => $this->user->id, 'display_name' => 'Alice', 'status' => ParticipantStatus::Confirmed,
        ]);

        $this->deleteJson('/api/v1/users/me', ['password' => 'password'])->assertNoContent();

        expect($event->members()->count())->toBe(1)->and($participant->fresh())->user_id->toBeNull();
    });
});
