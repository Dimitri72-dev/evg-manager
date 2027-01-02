<?php

declare(strict_types=1);

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\Transport\Models\Trip;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\QueryException;

const PIN = ['latitude' => 45.899247, 'longitude' => 6.129384];

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create();
    $this->url = "/api/v1/events/{$this->event->id}";
    $this->asGuest = function (bool $isHonoree = false): array {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');
        Participant::factory()->for($this->event)->withToken('jeton')->create(['is_honoree' => $isHonoree]);

        return $this->getJson('/api/v1/guest/map')->assertOk()->json('data');
    };
});

it('enregistre le repere de chaque lieu, puis le retire', function (string $path, array $fields): void {
    $fields += ['visibility' => 'participants'];
    $this->postJson("$this->url/$path", [...$fields, ...PIN])->assertCreated();
    $point = $this->getJson("$this->url/map")->assertOk()->assertJsonCount(1, 'data')->json('data.0');
    expect($point)->toMatchArray([...PIN, 'visibility' => 'participants']);

    $this->putJson("$this->url/$path/{$point['id']}", $fields)->assertSuccessful();
    $this->getJson("$this->url/map")->assertJsonCount(0, 'data');
})->with([
    'activite' => ['activities', ['name' => 'Karting', 'booking_status' => 'idea']],
    'etape' => ['planning', ['title' => 'Apero', 'starts_at' => '2027-06-12T18:00']],
    'logement' => ['accommodations', ['name' => 'Gite']],
    'trajet' => ['trips', ['label' => 'Voiture', 'seats' => 3]],
]);

it('refuse un repere incomplet ou hors du globe', function (array $pin, string $field): void {
    $this->postJson("$this->url/accommodations", ['name' => 'Gite', ...$pin])->assertJsonValidationErrors($field);
})->with([
    [['latitude' => 45], 'longitude'], [['longitude' => 6], 'latitude'],
    [['latitude' => 91, 'longitude' => 6], 'latitude'], [['latitude' => 45, 'longitude' => 181], 'longitude'],
    [['latitude' => 'x', 'longitude' => 6], 'latitude'],
]);

it('refuse aussi un repere incomplet dans la base', function (): void {
    Accommodation::factory()->for($this->event)->create(['latitude' => 45]);
})->throws(QueryException::class, 'coordinates');

it('ne montre au participant que les lieux de ce qu\'il voit', function (bool $isHonoree, array $expected): void {
    foreach (Visibility::cases() as $visibility) {
        $fields = ['visibility' => $visibility, ...PIN];
        $activity = Activity::factory()->for($this->event)->create([...$fields, 'name' => "Activite $visibility->value"]);
        ScheduleItem::factory()->for($this->event)->create(['title' => null, 'visibility' => Visibility::Everyone, 'activity_id' => $activity->id]);
        Accommodation::factory()->for($this->event)->create([...$fields, 'name' => "Logement $visibility->value"]);
        Trip::factory()->for($this->event)->create([...$fields, 'label' => "Trajet $visibility->value"]);
    }
    Activity::factory()->for($this->event)->create([...PIN, 'name' => 'Hors planning', 'visibility' => Visibility::Everyone]);
    Accommodation::factory()->create([...PIN, 'visibility' => Visibility::Everyone]);

    $points = ($this->asGuest)($isHonoree);
    expect(array_column($points, 'label'))->toBe($expected)->and($points[0])->not->toHaveKey('visibility');
})->with([
    [false, ['Activite participants', 'Activite everyone', 'Logement participants', 'Logement everyone', 'Trajet participants', 'Trajet everyone']],
    [true, ['Activite everyone', 'Logement everyone', 'Trajet everyone']],
]);

it('ne reprend le repere de l\'activite que si l\'etape a lieu au meme endroit', function (): void {
    $activity = Activity::factory()->for($this->event)->create([...PIN, 'name' => 'Karting']);
    $item = ScheduleItem::factory()->for($this->event)->create(['activity_id' => $activity->id]);
    ScheduleItem::factory()->for($this->event)->create(['activity_id' => $activity->id]);
    expect(($this->asGuest)())->toHaveCount(1);
    $this->withHeader('Origin', '')->get("$this->url/planning/export?format=ics&audience=participants")->assertSee('GEO:45.899247;6.129384', false);

    $this->event->scheduleItems()->whereKeyNot($item->id)->delete();
    $item->update(['address' => 'Ailleurs']);
    $this->withHeader('Origin', 'http://localhost:5173')->getJson('/api/v1/guest/map')->assertJsonCount(0, 'data');
});

it('masque une activite annulee', function (): void {
    Activity::factory()->for($this->event)->create([...PIN, 'booking_status' => BookingStatus::Cancelled]);
    $this->getJson("$this->url/map")->assertOk()->assertJsonCount(0, 'data');
});
