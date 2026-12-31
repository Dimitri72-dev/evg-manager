<?php

declare(strict_types=1);

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;

const SECRET = 'jeton-de-test';

beforeEach(function (): void {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173')->withCredentials();
    $this->event = Event::factory()->create([
        'name' => 'EVG de Bob', 'location' => 'Lieu secret', 'practical_info' => 'Info secrete', 'description' => 'Texte secret',
    ]);
    $this->participant = Participant::factory()->for($this->event)->withToken(SECRET)
        ->create(['display_name' => 'Zoe', 'internal_notes' => 'Note interne']);
});

it('ouvre l\'espace avec un cookie protege et note que l\'invitation est vue', function (): void {
    $response = $this->postJson('/api/v1/guest/session', ['token' => SECRET])
        ->assertOk()
        ->assertJsonPath('data.participant.status', 'pending')
        ->assertJsonPath('data.event.location', 'Lieu secret');
    $cookie = $response->getCookie(AuthenticateGuest::COOKIE, false);

    expect($cookie?->isHttpOnly())->toBeTrue()
        ->and($cookie?->getSameSite())->toBe('lax')
        ->and($cookie?->getPath())->toBe('/api/v1/guest')
        ->and($cookie?->getValue())->not->toContain(SECRET)
        ->and($response->getContent())->not->toContain('Note interne', $this->participant->id, $this->event->id);
});

it('reserve le cookie au HTTPS des que le site l\'utilise, meme sans reglage', function (string $scheme, bool $secure): void {
    app('cookie')->setDefaultPathAndDomain('/', null, null, 'lax');

    $cookie = $this->postJson("$scheme://localhost/api/v1/guest/session", ['token' => SECRET])
        ->assertOk()
        ->getCookie(AuthenticateGuest::COOKIE, false);

    expect($cookie?->isSecure())->toBe($secure);
})->with(['https' => ['https', true], 'http' => ['http', false]]);

it('ne change pas une reponse deja donnee en rouvrant le lien', function (): void {
    $this->participant->update(['status' => ParticipantStatus::Confirmed]);

    $this->postJson('/api/v1/guest/session', ['token' => SECRET])->assertJsonPath('data.participant.status', 'confirmed');
});

it('enregistre la presence et les remarques, et rien d\'autre', function (): void {
    $this->withCookie(AuthenticateGuest::COOKIE, SECRET);

    $this->putJson('/api/v1/guest/rsvp', ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.participant.status', 'confirmed');
    $this->putJson('/api/v1/guest/rsvp', ['status' => 'invited'])->assertJsonValidationErrors('status');
    $this->patchJson('/api/v1/guest/me', [
        'guest_notes' => 'Allergie aux noix', 'is_honoree' => true, 'internal_notes' => 'x', 'display_name' => 'Pirate', 'status' => 'declined',
    ])->assertOk();

    expect($this->participant->fresh())
        ->guest_notes->toBe('Allergie aux noix')
        ->status->toBe(ParticipantStatus::Confirmed)
        ->responded_at->not->toBeNull()
        ->is_honoree->toBeFalse()
        ->internal_notes->toBe('Note interne')
        ->display_name->toBe('Zoe');
});

it('coupe un acces ouvert des que le lien est revoque ou expire', function (array $change): void {
    $this->withCookie(AuthenticateGuest::COOKIE, SECRET);
    $this->getJson('/api/v1/guest/session')->assertOk();

    AccessToken::query()->update($change);

    $this->getJson('/api/v1/guest/session')->assertUnauthorized();
    $this->putJson('/api/v1/guest/rsvp', ['status' => 'declined'])->assertUnauthorized();
    $this->postJson('/api/v1/guest/session', ['token' => SECRET])->assertUnauthorized();
})->with([
    'revoque' => fn () => ['revoked_at' => now()],
    'expire' => fn () => ['expires_at' => now()->subSecond()],
]);

it('refuse un acces absent, inconnu ou venant d\'une autre origine', function (): void {
    $this->getJson('/api/v1/guest/session')->assertUnauthorized();
    $this->postJson('/api/v1/guest/session', ['token' => 'inconnu'])->assertUnauthorized();
    $this->postJson('/api/v1/guest/session', ['token' => ['x']])->assertJsonValidationErrors('token');
    $this->withHeader('Origin', 'https://pirate.example')->postJson('/api/v1/guest/session', ['token' => SECRET])->assertForbidden();
});

it('ne revele rien d\'autre que le nom et les dates au futur marie', function (): void {
    $this->participant->update(['is_honoree' => true]);

    $response = $this->postJson('/api/v1/guest/session', ['token' => SECRET])->assertOk();

    expect(array_keys($response->json('data.event')))->toBe(['name', 'starts_at', 'ends_at', 'timezone'])
        ->and($response->getContent())->not->toContain('secret');
});

it('n\'ouvre aucune route d\'organisateur', function (): void {
    $this->withCookie(AuthenticateGuest::COOKIE, SECRET);

    $this->getJson("/api/v1/events/{$this->event->id}")->assertUnauthorized();
    $this->getJson("/api/v1/events/{$this->event->id}/participants")->assertUnauthorized();
});
