<?php

declare(strict_types=1);

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Accommodation\Models\Room;
use App\Modules\Accommodation\Models\RoomAssignment;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['timezone' => 'Europe/Paris']);
    $this->url = "/api/v1/events/{$this->event->id}/accommodations";
    $this->lodging = fn (array $fields = []): Accommodation => Accommodation::factory()->for($this->event)->create($fields);
    $this->person = fn (string $name, array $fields = []): Participant => Participant::factory()->for($this->event)->create(['display_name' => $name, ...$fields]);
    // Enregistre une chambre par l'API.
    $this->room = fn (Accommodation $lodging, int $beds, array $people = [], ?string $id = null) => $this->json(
        $id === null ? 'POST' : 'PUT',
        "$this->url/$lodging->id/rooms".($id === null ? '' : "/$id"),
        ['name' => 'Chambre bleue', 'beds' => $beds, 'participant_ids' => array_column($people, 'id')],
    );
});

describe('logements', function (): void {
    it('cree, remplace et supprime un logement', function (): void {
        $id = $this->postJson($this->url, [
            'name' => 'Gite', 'price_cents' => 45000, 'capacity' => 8, 'check_in_at' => '2027-06-12T16:00', 'check_out_at' => '2027-06-13T10:00',
        ])->assertCreated()->json('data.id');
        ($this->room)(Accommodation::sole(), 4)->assertCreated();
        $this->getJson($this->url)->assertOk()
            ->assertJsonPath('data.accommodations.0.check_in_at', '2027-06-12T14:00:00Z')
            ->assertJsonPath('data.accommodations.0.visibility', 'participants')
            ->assertJsonPath('data.accommodations.0.rooms.0.beds', 4);

        $this->putJson("$this->url/$id", ['name' => 'Grand gite', 'visibility' => 'everyone'])->assertNoContent();
        expect(Accommodation::sole())->name->toBe('Grand gite')->price_cents->toBeNull()->and(Room::count())->toBe(1);
        $this->deleteJson("$this->url/$id")->assertNoContent();
        expect(Room::count())->toBe(0);
    });

    it('refuse une saisie invalide', function (array $fields, string $error): void {
        $this->postJson($this->url, ['name' => 'Gite', ...$fields])->assertJsonValidationErrors($error);
    })->with([
        'nom vide' => [['name' => ''], 'name'],
        'depart sans arrivee' => [['check_out_at' => '2027-06-13T10:00'], 'check_in_at'],
        'depart avant arrivee' => [['check_in_at' => '2027-06-13T10:00', 'check_out_at' => '2027-06-12T10:00'], 'check_out_at'],
        'aucun couchage' => [['capacity' => 0], 'capacity'],
        'prix negatif' => [['price_cents' => -1], 'price_cents'],
    ]);

    it('exige la visibilite au remplacement', function (): void {
        $this->putJson("$this->url/".($this->lodging)()->id, ['name' => 'Gite'])->assertJsonValidationErrors('visibility');
    });
});

describe('chambres', function (): void {
    it('ne depasse jamais les couchages d\'une chambre', function (): void {
        $lodging = ($this->lodging)();
        $people = array_map($this->person, ['Ana', 'Bob', 'Cleo']);

        ($this->room)($lodging, 2, $people)->assertJsonValidationErrors(['participant_ids' => 'Cette chambre n\'a que 2 couchages.']);
        $id = ($this->room)($lodging, 3, $people)->assertCreated()->json('data.id');
        // Retirer un lit occupe est refuse aussi.
        ($this->room)($lodging, 2, $people, $id)->assertJsonValidationErrors('participant_ids');
        ($this->room)($lodging, 2, [$people[0]], $id)->assertNoContent();
        expect(RoomAssignment::pluck('participant_id')->all())->toBe([$people[0]->id]);
    });

    it('ne depasse jamais les couchages du logement', function (): void {
        $lodging = ($this->lodging)(['capacity' => 5]);
        $id = ($this->room)($lodging, 3)->assertCreated()->json('data.id');
        ($this->room)($lodging, 3)->assertJsonValidationErrors('beds');
        ($this->room)($lodging, 5, [], $id)->assertNoContent();

        $this->putJson("$this->url/$lodging->id", ['name' => 'Gite', 'visibility' => 'participants', 'capacity' => 4])->assertJsonValidationErrors('capacity');
    });

    it('ne loge personne deux fois dans un logement, mais le permet dans un autre', function (): void {
        $lodging = ($this->lodging)();
        $ana = ($this->person)('Ana');
        ($this->room)($lodging, 2, [$ana])->assertCreated();

        ($this->room)($lodging, 2, [$ana])->assertJsonValidationErrors('participant_ids');
        ($this->room)(($this->lodging)(), 2, [$ana])->assertCreated();
    });

    it('refuse un participant d\'un autre evenement, jusque dans la base', function (): void {
        $lodging = ($this->lodging)();
        $foreign = Participant::factory()->create();
        ($this->room)($lodging, 2, [$foreign])->assertJsonValidationErrors('participant_ids');

        $room = $lodging->rooms()->create(['name' => 'A', 'beds' => 2]);
        expect(fn () => $room->assignments()->create([
            'event_id' => $this->event->id, 'accommodation_id' => $lodging->id, 'participant_id' => $foreign->id,
        ]))->toThrow(QueryException::class);
    });

    it('ne donne pas acces a la chambre d\'un autre logement', function (): void {
        $room = ($this->lodging)()->rooms()->create(['name' => 'A', 'beds' => 2]);
        ($this->room)(($this->lodging)(), 2, [], $room->id)->assertNotFound();
        $this->deleteJson("$this->url/".($this->lodging)()->id."/rooms/$room->id")->assertNotFound();
    });

    it('libere le lit d\'un participant supprime, et disparait avec l\'evenement', function (): void {
        $lodging = ($this->lodging)();
        $people = [($this->person)('Ana'), ($this->person)('Bob')];
        ($this->room)($lodging, 2, $people)->assertCreated();
        $people[0]->delete();
        expect(RoomAssignment::count())->toBe(1);

        $this->deleteJson("/api/v1/events/{$this->event->id}", ['name' => $this->event->name])->assertNoContent();
        expect(Accommodation::count())->toBe(0)->and(RoomAssignment::count())->toBe(0);
    });
});

describe('espace participant', function (): void {
    beforeEach(function (): void {
        $this->open = function (array $fields): Participant {
            config(['sanctum.stateful' => ['localhost:5173']]);
            $participant = Participant::factory()->for($this->event)->withToken('jeton')->create($fields);
            $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');

            return $participant;
        };
    });

    it('montre sa chambre et l\'acces, sans rien de reserve aux organisateurs', function (): void {
        $lodging = ($this->lodging)(['access_info' => 'Code 1234', 'owner_contact' => 'Mme Martin', 'booking_notes' => 'Acompte', 'price_cents' => 98765]);
        $zoe = ($this->open)(['display_name' => 'Zoe', 'status' => ParticipantStatus::Confirmed]);
        ($this->room)($lodging, 2, [$zoe, ($this->person)('Voisin')])->assertCreated();

        $response = $this->getJson('/api/v1/guest/accommodations')->assertOk()
            ->assertJsonPath('data.0.room', 'Chambre bleue')->assertJsonPath('data.0.access_info', 'Code 1234');
        expect($response->getContent())->not->toContain('Martin', 'Acompte', '98765', 'Voisin', $zoe->id);
    });

    it('reserve les informations d\'acces a ceux qui ont confirme', function (ParticipantStatus $status): void {
        ($this->lodging)(['access_info' => 'Code 1234']);
        ($this->open)(['status' => $status]);
        expect($this->getJson('/api/v1/guest/accommodations')->assertOk()->getContent())->not->toContain('1234');
    })->with([ParticipantStatus::Invited, ParticipantStatus::Pending, ParticipantStatus::Declined]);

    it('respecte la visibilite', function (bool $isHonoree, array $expected): void {
        foreach (Visibility::cases() as $visibility) {
            ($this->lodging)(['name' => $visibility->value, 'visibility' => $visibility]);
        }
        ($this->open)(['is_honoree' => $isHonoree, 'status' => ParticipantStatus::Confirmed]);
        expect($this->getJson('/api/v1/guest/accommodations')->json('data.*.name'))->toEqualCanonicalizing($expected);
    })->with([
        'participant' => [false, ['participants', 'everyone']],
        'futur marie' => [true, ['everyone']],
    ]);
});
