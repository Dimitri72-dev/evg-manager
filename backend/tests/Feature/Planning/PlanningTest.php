<?php

declare(strict_types=1);

use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Actions\DeleteEvent;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create();
    $this->url = "/api/v1/events/{$this->event->id}/planning";
});

it('ajoute une etape a l\'heure du lieu, y compris apres minuit', function (): void {
    $this->postJson($this->url, ['title' => 'Soiree', 'starts_at' => '2027-06-12T23:00', 'ends_at' => '2027-06-13T02:00', 'travel_minutes' => 20])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Soiree')
        ->assertJsonPath('data.starts_at', '2027-06-12T21:00:00Z')
        ->assertJsonPath('data.ends_at', '2027-06-13T00:00:00Z');
    $this->postJson($this->url, ['title' => 'Rendez-vous', 'starts_at' => '2027-06-12T09:00'])->assertCreated();

    expect($this->getJson($this->url)->json('data.*.label'))->toBe(['Rendez-vous', 'Soiree']);
});

it('reprend le nom et l\'adresse de l\'activite, sauf precision contraire', function (): void {
    $activity = Activity::factory()->for($this->event)->create(['name' => 'Karting', 'address' => 'Piste']);
    $id = $this->postJson($this->url, ['activity_id' => $activity->id, 'starts_at' => '2027-06-12T10:00'])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Karting')
        ->assertJsonPath('data.place', 'Piste')
        ->json('data.id');

    $this->putJson("$this->url/$id", ['activity_id' => $activity->id, 'title' => 'Depart', 'address' => 'Gare', 'starts_at' => '2027-06-12T11:00', 'visibility' => 'everyone'])
        ->assertOk()
        ->assertJsonPath('data.label', 'Depart')
        ->assertJsonPath('data.place', 'Gare')
        ->assertJsonPath('data.starts_at', '2027-06-12T09:00:00Z')
        ->assertJsonPath('data.effective_visibility', 'participants');

    $this->deleteJson("$this->url/$id")->assertNoContent();
    expect(Activity::count())->toBe(1);
});

it('refuse des donnees invalides', function (array $data, string $field): void {
    $this->postJson($this->url, ['title' => 'X', 'starts_at' => '2027-06-12T10:00', ...$data])->assertJsonValidationErrors($field);
})->with([
    'ni titre ni activite' => [['title' => null], 'title'],
    'sans debut' => [['starts_at' => null], 'starts_at'],
    'fin avant debut' => [['ends_at' => '2027-06-12T09:59'], 'ends_at'],
    'activite inconnue' => [['activity_id' => '0190a3c4-0000-7000-8000-000000000000'], 'activity_id'],
    'activite de type inattendu' => [['activity_id' => ['x']], 'activity_id'],
    'trajet negatif' => [['travel_minutes' => -5], 'travel_minutes'],
]);

it('isole le planning de deux evenements du meme organisateur', function (): void {
    $other = Event::factory()->withMember($this->user)->create();
    $activity = Activity::factory()->for($other)->create();
    $item = ScheduleItem::factory()->for($other)->create();

    $this->postJson($this->url, ['activity_id' => $activity->id, 'starts_at' => '2027-06-12T10:00'])->assertJsonValidationErrors('activity_id');
    $this->putJson("$this->url/$item->id", ['title' => 'X', 'starts_at' => '2027-06-12T10:00', 'visibility' => 'everyone'])->assertNotFound();
    $this->deleteJson("$this->url/$item->id")->assertNotFound();

    // La base refuse aussi ce lien, controle a la fin de la transaction.
    expect(function () use ($activity): void {
        ScheduleItem::factory()->for($this->event)->create(['activity_id' => $activity->id]);
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    })->toThrow(QueryException::class, 'foreign key');
});

it('limite un co-organisateur a la consultation', function (): void {
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);

    $this->getJson($this->url)->assertOk();
    $this->postJson($this->url, ['title' => 'X', 'starts_at' => '2027-06-12T10:00'])->assertForbidden();
});

it('garde les heures locales quand le fuseau de l\'evenement change', function (): void {
    $item = ScheduleItem::factory()->for($this->event)->create(['starts_at' => '2027-06-12 07:00', 'ends_at' => '2027-06-12 08:00']);

    $this->patchJson("/api/v1/events/{$this->event->id}", ['timezone' => 'Europe/London', 'starts_at' => null, 'ends_at' => null])->assertOk();

    // 09h00 a Paris devient 09h00 a Londres.
    expect($item->fresh())
        ->starts_at->toIso8601ZuluString()->toBe('2027-06-12T08:00:00Z')
        ->ends_at->toIso8601ZuluString()->toBe('2027-06-12T09:00:00Z');
});

it('se supprime avec son evenement', function (): void {
    $activity = Activity::factory()->for($this->event)->create();
    ScheduleItem::factory()->for($this->event)->create(['activity_id' => $activity->id]);

    app(DeleteEvent::class)->handle($this->event, $this->user);
    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

    expect(ScheduleItem::count())->toBe(0)->and(Activity::count())->toBe(0);
});

describe('espace participant', function (): void {
    beforeEach(function (): void {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');
        $this->guest = Participant::factory()->for($this->event)->withToken('jeton')->create();
    });

    it('applique la visibilite la plus restrictive de l\'etape et de son activite', function (Visibility $item, ?Visibility $activity, bool $guest, bool $honoree): void {
        ScheduleItem::factory()->for($this->event)->create([
            'visibility' => $item,
            'activity_id' => $activity ? Activity::factory()->for($this->event)->create(['visibility' => $activity])->id : null,
        ]);

        expect($this->getJson('/api/v1/guest/planning')->assertOk()->json('data'))->toHaveCount((int) $guest);
        $this->guest->update(['is_honoree' => true]);
        expect($this->getJson('/api/v1/guest/planning')->assertOk()->json('data'))->toHaveCount((int) $honoree);
        // Le niveau affiche a l'organisateur correspond au filtre applique.
        $shown = $this->getJson($this->url)->json('data.0.effective_visibility');
        expect($shown)->toBe($honoree ? 'everyone' : ($guest ? 'participants' : 'organizers'));
    })->with([
        [Visibility::Everyone, null, true, true],
        [Visibility::Participants, null, true, false],
        [Visibility::Organizers, null, false, false],
        [Visibility::Everyone, Visibility::Everyone, true, true],
        [Visibility::Everyone, Visibility::Participants, true, false],
        [Visibility::Everyone, Visibility::Organizers, false, false],
        [Visibility::Participants, Visibility::Everyone, true, false],
        [Visibility::Participants, Visibility::Organizers, false, false],
        [Visibility::Organizers, Visibility::Everyone, false, false],
    ]);

    it('ne montre que les champs utiles et masque les activites annulees', function (): void {
        $activity = Activity::factory()->for($this->event)->create([
            'description' => 'Casque fourni', 'contact' => 'Contact prive', 'booking_notes' => 'Code prive', 'price_total_cents' => 98765,
        ]);
        ScheduleItem::factory()->for($this->event)->create(['title' => null, 'activity_id' => $activity->id]);
        ScheduleItem::factory()->create(['title' => 'Autre evenement', 'visibility' => Visibility::Everyone]);

        $response = $this->getJson('/api/v1/guest/planning')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'Karting')
            ->assertJsonPath('data.0.description', 'Casque fourni');
        expect($response->getContent())->not->toContain('prive', '98765', 'visibility', $activity->id);

        $activity->update(['booking_status' => BookingStatus::Cancelled]);
        $this->getJson('/api/v1/guest/planning')->assertJsonCount(0, 'data');
    });

    it('exige un lien valide', function (): void {
        $this->withCookie(AuthenticateGuest::COOKIE, 'inconnu')->getJson('/api/v1/guest/planning')->assertUnauthorized();
    });
});
