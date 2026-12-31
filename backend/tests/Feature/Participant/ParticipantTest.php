<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLog;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create();
    $this->url = "/api/v1/events/{$this->event->id}/participants";
});

it('ajoute, modifie, liste et supprime un participant', function (): void {
    $id = $this->postJson($this->url, ['display_name' => 'Zoe', 'email' => 'zoe@example.com', 'internal_notes' => 'Arrive tard'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'invited')
        ->assertJsonPath('data.is_organizer', false)
        ->json('data.id');
    Participant::factory()->for($this->event)->create(['display_name' => 'Adam']);
    Participant::factory()->create();

    expect($this->getJson($this->url)->assertOk()->json('data.*.display_name'))->toBe(['Adam', 'Zoe']);
    $this->patchJson("$this->url/$id", ['status' => 'confirmed'])->assertOk()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.internal_notes', 'Arrive tard');
    expect(Participant::findOrFail($id)->responded_at)->not->toBeNull();

    $this->deleteJson("$this->url/$id")->assertNoContent();
    expect(Participant::find($id))->toBeNull()
        ->and(AuditLog::sole())->action->toBe(AuditAction::ParticipantDeleted)->subject_id->toBe($id);
});

it('refuse des donnees invalides', function (array $data, string $field): void {
    $this->postJson($this->url, ['display_name' => 'Zoe', ...$data])->assertJsonValidationErrors($field);
})->with([
    'nom vide' => [['display_name' => ''], 'display_name'],
    'email invalide' => [['email' => 'x'], 'email'],
    'statut inconnu' => [['status' => 'peut-etre'], 'status'],
    'statut de type inattendu' => [['status' => ['x']], 'status'],
]);

it('isole les participants et leurs liens, meme entre deux evenements du meme organisateur', function (): void {
    $other = Participant::factory()->for(Event::factory()->withMember($this->user))->withToken('autre')->create();
    $own = Participant::factory()->for($this->event)->create();
    $token = AccessToken::sole();

    $this->getJson("$this->url/$other->id")->assertNotFound();
    $this->patchJson("$this->url/$other->id", ['display_name' => 'Pirate'])->assertNotFound();
    $this->deleteJson("$this->url/$other->id")->assertNotFound();
    $this->postJson("$this->url/$other->id/access-tokens")->assertNotFound();
    $this->deleteJson("$this->url/$own->id/access-tokens/$token->id")->assertNotFound();
    expect($token->fresh()?->revoked_at)->toBeNull();
});

it('interdit en base un lien vers un participant d\'un autre evenement', function (): void {
    Participant::factory()->create()->accessTokens()->create([
        'event_id' => $this->event->id, 'token_hash' => AccessToken::hash('x'), 'expires_at' => now()->addDay(),
    ]);
})->throws(QueryException::class, 'foreign key');

it('limite un co-organisateur a la consultation', function (): void {
    $participant = Participant::factory()->for($this->event)->create();
    $this->actingAs($helper = User::factory()->create());
    $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);

    $this->getJson($this->url)->assertOk();
    $this->postJson($this->url, ['display_name' => 'X'])->assertForbidden();
    $this->patchJson("$this->url/$participant->id", ['display_name' => 'X'])->assertForbidden();
    $this->getJson("$this->url/$participant->id/access-tokens")->assertForbidden();
    $this->postJson("$this->url/$participant->id/access-tokens")->assertForbidden();
});

it('garde la fiche de l\'organisateur', function (): void {
    $participant = Participant::factory()->for($this->event)->create(['user_id' => $this->user->id]);

    $this->deleteJson("$this->url/$participant->id")->assertConflict();
    $this->patchJson("$this->url/$participant->id", ['is_honoree' => true])->assertJsonValidationErrors('is_honoree');
});

describe('futur marie', function (): void {
    it('est unique', function (): void {
        $this->postJson($this->url, ['display_name' => 'Bob', 'is_honoree' => true])->assertCreated();
        $this->postJson($this->url, ['display_name' => 'Max', 'is_honoree' => true])->assertJsonValidationErrors('is_honoree');

        expect(Participant::count())->toBe(1);
    });

    it('n\'a de lien que sur confirmation explicite', function (): void {
        $bob = Participant::factory()->for($this->event)->create(['is_honoree' => true]);
        $url = "$this->url/$bob->id/access-tokens";

        $this->postJson($url)->assertJsonValidationErrors('confirm_honoree');
        $this->postJson($url, ['confirm_honoree' => false])->assertJsonValidationErrors('confirm_honoree');
        expect(AccessToken::count())->toBe(0);

        $this->postJson($url, ['confirm_honoree' => true])->assertCreated();
        expect(AuditLog::sole()->metadata)->toBe(['honoree' => true, 'participant_id' => $bob->id]);
    });

    it('perd ses anciens liens lorsqu\'il est designe', function (): void {
        $bob = Participant::factory()->for($this->event)->withToken('ancien')->create();

        $this->patchJson("$this->url/$bob->id", ['is_honoree' => true])->assertOk();

        expect(AccessToken::usable()->count())->toBe(0);
        // Une autre modification ne revoque pas un lien accorde ensuite.
        $this->postJson("$this->url/$bob->id/access-tokens", ['confirm_honoree' => true])->assertCreated();
        $this->patchJson("$this->url/$bob->id", ['is_honoree' => true, 'phone' => '0600000000'])->assertOk();
        expect(AccessToken::usable()->count())->toBe(1);
    });
});

it('ne montre l\'adresse du lien qu\'une fois et ne stocke que son empreinte', function (): void {
    $participant = Participant::factory()->for($this->event)->create();
    $url = "$this->url/$participant->id/access-tokens";

    $link = $this->postJson($url)->assertCreated()->json('url');
    [$base, $secret] = explode('#', $link);

    expect($base)->toBe(config('app.url').'/i')->and($secret)->toMatch('/^[0-9a-f]{64}$/')
        ->and(AccessToken::sole()->token_hash)->toBe(hash('sha256', $secret))
        ->and($this->getJson($url)->assertJsonCount(1, 'data')->getContent())->not->toContain($secret, hash('sha256', $secret))
        ->and(AuditLog::sole()->toJson())->not->toContain($secret);
});
