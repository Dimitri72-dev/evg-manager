<?php

declare(strict_types=1);

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\Transport\Models\Trip;
use App\Modules\Transport\Models\TripPassenger;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->travelTo('2027-06-01 12:00');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['timezone' => 'Europe/Paris']);
    $this->url = "/api/v1/events/{$this->event->id}/trips";
    $this->trip = fn (array $fields = []): Trip => Trip::factory()->for($this->event)->create($fields);
    $this->person = fn (string $name, array $fields = []): Participant => Participant::factory()->for($this->event)
        ->create(['display_name' => $name, 'status' => ParticipantStatus::Confirmed, ...$fields]);
    $this->seat = fn (Trip $trip, Participant $participant) => $this->putJson("$this->url/$trip->id/passengers/$participant->id");
});

describe('organisation', function (): void {
    it('cree, remplace et supprime un trajet sans perdre ses passagers', function (): void {
        $driver = ($this->person)('Ana');
        $id = $this->postJson($this->url, ['label' => 'Van', 'seats' => 7, 'driver_id' => $driver->id, 'departs_at' => '2027-06-12T08:30'])
            ->assertCreated()->json('data.id');
        $bob = ($this->person)('Bob');
        ($this->seat)(Trip::sole(), $bob)->assertNoContent();

        $this->putJson("$this->url/$id", ['label' => 'Grand van', 'seats' => 8, 'visibility' => 'everyone', 'departs_at' => '2027-06-12T09:00'])->assertNoContent();
        $this->getJson($this->url)->assertOk()
            ->assertJsonPath('data.trips.0.label', 'Grand van')->assertJsonPath('data.trips.0.driver_id', null)
            ->assertJsonPath('data.trips.0.departs_at', '2027-06-12T07:00:00Z')
            ->assertJsonPath('data.trips.0.passenger_ids', [$bob->id]);
        $this->deleteJson("$this->url/$id")->assertNoContent();
        expect(TripPassenger::count())->toBe(0);
    });

    it('refuse une saisie invalide', function (array $fields, string $error): void {
        $this->postJson($this->url, ['label' => 'Van', 'seats' => 3, ...$fields])->assertJsonValidationErrors($error);
    })->with([
        'nom vide' => [['label' => ''], 'label'],
        'aucune place' => [['seats' => 0], 'seats'],
        'date mal formee' => [['departs_at' => '12/06/2027'], 'departs_at'],
    ]);

    it('refuse un conducteur ou un passager d\'un autre evenement', function (): void {
        $foreign = Participant::factory()->create();
        $trip = ($this->trip)();
        $this->postJson($this->url, ['label' => 'Van', 'seats' => 3, 'driver_id' => $foreign->id])->assertJsonValidationErrors('driver_id');
        ($this->seat)($trip, $foreign)->assertNotFound();

        expect(fn () => $trip->passengers()->create(['event_id' => $this->event->id, 'participant_id' => $foreign->id]))->toThrow(QueryException::class);
    });

    it('ne depasse jamais les places', function (): void {
        $trip = ($this->trip)(['seats' => 2]);
        [$ana, $bob, $cleo] = array_map($this->person, ['Ana', 'Bob', 'Cleo']);
        ($this->seat)($trip, $ana)->assertNoContent();
        ($this->seat)($trip, $bob)->assertNoContent();
        ($this->seat)($trip, $cleo)->assertConflict();
        // Reinscrire la meme personne ne prend pas une seconde place.
        ($this->seat)($trip, $ana)->assertNoContent();

        $this->putJson("$this->url/$trip->id", ['label' => 'Van', 'seats' => 1, 'visibility' => 'participants'])->assertJsonValidationErrors('seats');
        $this->deleteJson("$this->url/$trip->id/passengers/$ana->id")->assertNoContent();
        ($this->seat)($trip, $cleo)->assertNoContent();
    });

    it('ne laisse pas une personne conduire et etre passagere du meme vehicule', function (): void {
        $trip = ($this->trip)(['driver_id' => ($driver = ($this->person)('Ana'))->id]);
        ($this->seat)($trip, $driver)->assertConflict();
        ($this->seat)($trip, $bob = ($this->person)('Bob'))->assertNoContent();
        $this->putJson("$this->url/$trip->id", ['label' => 'Van', 'seats' => 2, 'visibility' => 'participants', 'driver_id' => $bob->id])->assertJsonValidationErrors('driver_id');
    });

    it('garde le trajet si son conducteur est supprime, et disparait avec l\'evenement', function (): void {
        $trip = ($this->trip)(['driver_id' => ($driver = ($this->person)('Ana'))->id]);
        ($this->seat)($trip, ($this->person)('Bob'))->assertNoContent();
        $driver->delete();
        expect($trip->refresh()->driver_id)->toBeNull();

        $this->deleteJson("/api/v1/events/{$this->event->id}", ['name' => $this->event->name])->assertNoContent();
        expect(Trip::count())->toBe(0)->and(TripPassenger::count())->toBe(0);
    });
});

describe('espace participant', function (): void {
    beforeEach(function (): void {
        $this->open = function (array $fields = []): Participant {
            config(['sanctum.stateful' => ['localhost:5173']]);
            $participant = Participant::factory()->for($this->event)->withToken('jeton')
                ->create(['display_name' => 'Zoe', 'status' => ParticipantStatus::Confirmed, ...$fields]);
            $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');

            return $participant;
        };
    });

    it('prend puis libere une place, sans voir les autres passagers', function (): void {
        $trip = ($this->trip)(['driver_id' => ($this->person)('Ana')->id]);
        ($this->seat)($trip, ($this->person)('Voisin'))->assertNoContent();
        ($this->open)();

        $response = $this->putJson("/api/v1/guest/trips/$trip->id/seat")->assertOk()
            ->assertJsonPath('data.0.is_passenger', true)->assertJsonPath('data.0.seats_left', 0)
            ->assertJsonPath('data.0.driver', 'Ana')->assertJsonPath('data.0.passengers', null);
        expect($response->getContent())->not->toContain('Voisin');
        $this->deleteJson("/api/v1/guest/trips/$trip->id/seat")->assertOk()->assertJsonPath('data.0.seats_left', 1);
    });

    it('montre ses passagers au conducteur seulement', function (): void {
        $trip = ($this->trip)(['driver_id' => ($this->open)()->id]);
        ($this->seat)($trip, ($this->person)('Voisin'))->assertNoContent();
        $this->getJson('/api/v1/guest/trips')->assertJsonPath('data.0.is_driver', true)->assertJsonPath('data.0.passengers', ['Voisin']);
    });

    it('refuse une place sans confirmation, apres le depart ou dans un vehicule plein', function (array $person, array $trip): void {
        $trip = ($this->trip)(['seats' => 1, ...$trip]);
        if ($trip->label === 'Plein') {
            ($this->seat)($trip, ($this->person)('Voisin'))->assertNoContent();
        }
        ($this->open)($person);
        $this->putJson("/api/v1/guest/trips/$trip->id/seat")->assertConflict();
    })->with([
        'pas encore confirme' => [['status' => ParticipantStatus::Pending], []],
        'decline' => [['status' => ParticipantStatus::Declined], []],
        'deja parti' => [[], ['departs_at' => '2027-05-31 10:00']],
        'plein' => [[], ['label' => 'Plein']],
    ]);

    it('respecte la visibilite, y compris pour s\'inscrire', function (bool $isHonoree, array $expected): void {
        foreach (Visibility::cases() as $visibility) {
            ($this->trip)(['label' => $visibility->value, 'visibility' => $visibility]);
        }
        Trip::factory()->create(['label' => 'ailleurs', 'visibility' => Visibility::Everyone]);
        ($this->open)(['is_honoree' => $isHonoree]);

        expect($this->getJson('/api/v1/guest/trips')->json('data.*.label'))->toEqualCanonicalizing($expected);
        foreach (Trip::all() as $trip) {
            $this->putJson("/api/v1/guest/trips/$trip->id/seat")->assertStatus(in_array($trip->label, $expected, true) ? 200 : 404);
        }
    })->with([
        'participant' => [false, ['participants', 'everyone']],
        'futur marie' => [true, ['everyone']],
    ]);
});
