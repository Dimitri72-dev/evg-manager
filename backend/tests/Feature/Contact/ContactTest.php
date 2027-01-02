<?php

declare(strict_types=1);

use App\Modules\Contact\Models\Contact;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Visibility\Visibility;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create();
    $this->url = "/api/v1/events/{$this->event->id}/contacts";
});

it('ajoute, remplace puis supprime un contact', function (): void {
    $id = $this->postJson($this->url, ['name' => 'Paul', 'role' => 'Temoin', 'phone' => '+33 6 12 34 56 78'])->assertCreated()
        ->assertJsonPath('data.visibility', 'participants')->json('data.id');
    $this->putJson("$this->url/$id", ['name' => 'Paul', 'email' => 'paul@example.com', 'visibility' => 'organizers'])->assertOk();
    $this->getJson($this->url)->assertExactJson(['data' => [
        ['id' => $id, 'name' => 'Paul', 'role' => null, 'phone' => null, 'email' => 'paul@example.com', 'visibility' => 'organizers'],
    ]]);

    $this->deleteJson("$this->url/$id")->assertNoContent();
    expect(Contact::count())->toBe(0);
});

it('refuse un contact injoignable ou mal saisi', function (array $data, string $field): void {
    $this->postJson($this->url, ['name' => 'Paul', 'phone' => '0612345678', ...$data])->assertJsonValidationErrors($field);
})->with([
    [['phone' => null], 'phone'], [['phone' => 'javascript:1'], 'phone'], [['phone' => '06*21#'], 'phone'], [['phone' => "06\n12345678"], 'phone'],
    [['email' => 'x'], 'email'], [['name' => ''], 'name'], [['visibility' => 'x'], 'visibility'],
]);

it('exige la visibilite au remplacement', function (): void {
    $contact = Contact::factory()->for($this->event)->create(['visibility' => Visibility::Organizers]);
    $this->putJson("$this->url/$contact->id", ['name' => 'Paul', 'phone' => '0612345678'])->assertJsonValidationErrors('visibility');
});

it('limite un co-organisateur sans permission, et isole les evenements', function (): void {
    $other = Contact::factory()->create();
    $this->deleteJson("$this->url/$other->id")->assertNotFound();

    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);
    $this->getJson($this->url)->assertOk();
    $this->postJson($this->url, ['name' => 'Paul', 'phone' => '0612345678'])->assertForbidden();
});

it('ne montre au participant que les contacts qui lui sont destines', function (bool $isHonoree, array $expected): void {
    foreach (Visibility::cases() as $visibility) {
        Contact::factory()->for($this->event)->create(['name' => $visibility->value, 'visibility' => $visibility]);
    }
    Contact::factory()->create(['visibility' => Visibility::Everyone]);
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');
    Participant::factory()->for($this->event)->withToken('jeton')->create(['is_honoree' => $isHonoree]);

    $response = $this->getJson('/api/v1/guest/contacts')->assertOk()->assertJsonMissingPath('data.0.visibility');
    expect($response->json('data.*.name'))->toBe($expected);
})->with([[false, ['everyone', 'participants']], [true, ['everyone']]]);

it('exige un lien valide', function (): void {
    $this->getJson('/api/v1/guest/contacts')->assertUnauthorized();
});
