<?php

declare(strict_types=1);

use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use App\Shared\Visibility\Visibility;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create();
    $this->url = "/api/v1/events/{$this->event->id}/activities";
});

it('ajoute, remplace et supprime une activite', function (): void {
    $id = $this->postJson($this->url, ['name' => 'Karting', 'price_per_person_cents' => 3550, 'website' => 'https://karting.example'])
        ->assertCreated()
        ->assertJsonPath('data.booking_status', 'idea')
        ->assertJsonPath('data.visibility', 'participants')
        ->assertJsonPath('data.price_per_person_cents', 3550)
        ->json('data.id');

    $this->putJson("$this->url/$id", ['name' => 'Paintball', 'booking_status' => 'booked', 'visibility' => 'organizers'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paintball')
        ->assertJsonPath('data.price_per_person_cents', null);

    $this->deleteJson("$this->url/$id")->assertNoContent();
    expect(Activity::count())->toBe(0)->and(AuditLog::sole()->action)->toBe(AuditAction::ActivityDeleted);
});

it('refuse des donnees invalides', function (array $data, string $field): void {
    $this->postJson($this->url, ['name' => 'Karting', ...$data])->assertJsonValidationErrors($field);
})->with([
    'nom absent' => [['name' => null], 'name'],
    'prix negatif' => [['price_total_cents' => -1], 'price_total_cents'],
    'prix a virgule' => [['price_total_cents' => 10.5], 'price_total_cents'],
    'site javascript' => [['website' => 'javascript:alert(1)'], 'website'],
    'site avec retour chariot' => [['website' => "javascript:%0Ahttps://x.example\nalert(1)"], 'website'],
    'maximum sous le minimum' => [['min_participants' => 8, 'max_participants' => 4], 'max_participants'],
    'visibilite inconnue' => [['visibility' => 'public'], 'visibility'],
]);

it('exige la visibilite au remplacement, pour ne pas devoiler une surprise par oubli', function (): void {
    $activity = Activity::factory()->for($this->event)->create(['visibility' => Visibility::Organizers]);

    $this->putJson("$this->url/$activity->id", ['name' => 'Surprise', 'booking_status' => 'idea'])->assertJsonValidationErrors('visibility');
});

it('classe les activites', function (): void {
    [$a, $b, $c] = array_map(fn (string $name) => $this->postJson($this->url, ['name' => $name])->json('data.id'), ['A', 'B', 'C']);

    $this->putJson("$this->url/order", ['ids' => [$c, $a, $b]])->assertNoContent();
    expect($this->getJson($this->url)->json('data.*.name'))->toBe(['C', 'A', 'B']);

    // Liste incomplete ou contenant une activite d'ailleurs.
    $this->putJson("$this->url/order", ['ids' => [$c, $a]])->assertConflict();
    $this->putJson("$this->url/order", ['ids' => [$c, $a, Activity::factory()->create()->id]])->assertConflict();
    $this->putJson("$this->url/order", ['ids' => [$c, $a, $a]])->assertUnprocessable();
});

it('garde une activite presente au planning', function (): void {
    $activity = Activity::factory()->for($this->event)->create();
    ScheduleItem::factory()->for($this->event)->create(['activity_id' => $activity->id]);

    $this->deleteJson("$this->url/$activity->id")->assertConflict();
});

it('isole les activites de deux evenements du meme organisateur', function (): void {
    $other = Activity::factory()->for(Event::factory()->withMember($this->user))->create();

    $this->putJson("$this->url/$other->id", ['name' => 'X', 'booking_status' => 'idea', 'visibility' => 'everyone'])->assertNotFound();
    $this->deleteJson("$this->url/$other->id")->assertNotFound();
    expect($this->getJson($this->url)->json('data'))->toBe([]);
});

it('limite un co-organisateur a la consultation', function (): void {
    $activity = Activity::factory()->for($this->event)->create(['booking_status' => BookingStatus::Booked]);
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);

    $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data');
    $this->postJson($this->url, ['name' => 'X'])->assertForbidden();
    $this->putJson("$this->url/order", ['ids' => [$activity->id]])->assertForbidden();
    $this->deleteJson("$this->url/$activity->id")->assertForbidden();
});
