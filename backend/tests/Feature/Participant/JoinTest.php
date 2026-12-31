<?php

declare(strict_types=1);

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Jobs\SendInvitation;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\JoinLink;
use App\Modules\Participant\Models\JoinRequest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Queue::fake();
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->user = User::factory()->create(['name' => 'Alice']);
    $this->event = Event::factory()->withMember($this->user)->create(['name' => 'EVG de Bob', 'location' => 'Lieu secret']);
    $this->url = "/api/v1/events/{$this->event->id}";
    $this->link = fn (array $fields = []): JoinLink => $this->event->joinLinks()
        ->create(['token_hash' => AccessToken::hash('jeton'), 'expires_at' => now()->addDay(), ...$fields]);
    $this->ask = fn (string $name = 'Zoe', string $email = 'zoe@example.com') => $this->postJson('/api/v1/join', ['token' => 'jeton', 'display_name' => $name, 'email' => $email]);
    $this->request = fn (string $email = 'zoe@example.com'): JoinRequest => $this->event->joinRequests()->create(['display_name' => 'Zoe', 'email' => $email]);
    $this->approve = fn (JoinRequest $request) => $this->actingAs($this->user)->postJson("$this->url/join-requests/$request->id/approve");
});

describe('lien', function (): void {
    it('se cree, s\'utilise puis se revoque', function (): void {
        $this->actingAs($this->user);
        $response = $this->postJson("$this->url/join-links")->assertCreated();
        preg_match('~/rejoindre#([0-9a-f]{64})$~', $response->json('url'), $match);
        expect(JoinLink::sole()->token_hash)->toBe(AccessToken::hash($match[1]))
            ->and($this->getJson("$this->url/join-links")->assertJsonCount(1, 'data')->getContent())->not->toContain($match[1], 'token');

        $this->postJson('/api/v1/join/preview', ['token' => $match[1]])->assertOk()->assertExactJson(['data' => ['event_name' => 'EVG de Bob']]);
        $this->deleteJson("$this->url/join-links/{$response->json('data.id')}")->assertNoContent();
        $this->postJson('/api/v1/join/preview', ['token' => $match[1]])->assertUnauthorized();
        $this->getJson("$this->url/join-links")->assertJsonCount(0, 'data');
    });

    it('refuse de la meme facon un lien inconnu, expire, revoque ou epuise', function (?array $fields): void {
        if ($fields !== null) {
            ($this->link)()->forceFill($fields)->save();
        }
        $this->postJson('/api/v1/join/preview', ['token' => 'jeton'])->assertUnauthorized()->assertJsonPath('message', __('participant.invalid_link'));
        ($this->ask)()->assertUnauthorized()->assertJsonPath('message', __('participant.invalid_link'));
        expect(JoinRequest::count())->toBe(0);
    })->with([
        'inconnu' => [null],
        'expire' => [['expires_at' => '2020-01-01']],
        'revoque' => [['revoked_at' => '2020-01-01']],
        'epuise' => [['uses_count' => JoinLink::MAX_USES]],
    ]);

    it('limite le nombre de liens actifs', function (): void {
        $this->actingAs($this->user);
        foreach (range(1, 5) as $ignored) {
            $this->postJson("$this->url/join-links")->assertCreated();
        }
        $this->postJson("$this->url/join-links")->assertConflict();
    });
});

describe('demande', function (): void {
    it('attend l\'accord d\'un organisateur, sans rien donner ni reveler', function (): void {
        ($this->link)();
        Participant::factory()->for($this->event)->create(['display_name' => 'Deja la', 'email' => 'Connu@example.com']);

        $new = ($this->ask)()->assertStatus(202);
        $known = ($this->ask)('Autre', 'connu@example.com')->assertStatus(202);
        expect($known->getContent())->toBe($new->getContent())
            ->and(Participant::count())->toBe(1)->and(AccessToken::count())->toBe(0)
            ->and(JoinLink::sole()->uses_count)->toBe(2);
        Queue::assertNothingPushed();
    });

    it('ne laisse pas une seconde demande remplacer la premiere', function (): void {
        ($this->link)();
        ($this->ask)()->assertStatus(202);
        ($this->ask)('Pirate', 'ZOE@example.com')->assertStatus(202);
        expect(JoinRequest::sole()->display_name)->toBe('Zoe');
    });

    it('refuse une saisie invalide', function (string $name, string $email, string $field): void {
        ($this->link)();
        ($this->ask)($name, $email)->assertJsonValidationErrors($field);
    })->with([['', 'zoe@example.com', 'display_name'], ['Zoe', 'pas-une-adresse', 'email']]);
});

describe('traitement', function (): void {
    it('accepte : cree la fiche, envoie le lien prive et efface la demande', function (): void {
        ($this->approve)(($this->request)())->assertNoContent();
        expect(Participant::sole())->display_name->toBe('Zoe')->email->toBe('zoe@example.com')->and(JoinRequest::count())->toBe(0);
        Queue::assertPushed(SendInvitation::class, 1);
    });

    it('reprend la fiche qui porte deja cette adresse', function (): void {
        $existing = Participant::factory()->for($this->event)->create(['display_name' => 'Zozo', 'email' => 'Zoe@example.com']);
        $request = ($this->request)();
        $this->actingAs($this->user)->getJson("$this->url/join-requests")->assertJsonPath('data.0.existing_name', 'Zozo');
        ($this->approve)($request)->assertNoContent();
        expect(Participant::sole()->id)->toBe($existing->id)->and($existing->fresh()->display_name)->toBe('Zozo');
    });

    it('n\'envoie jamais de lien au futur marie', function (): void {
        Participant::factory()->for($this->event)->create(['email' => 'bob@example.com', 'is_honoree' => true]);
        ($this->approve)(($this->request)('bob@example.com'))->assertConflict();
        expect(JoinRequest::count())->toBe(1);
        Queue::assertNothingPushed();
    });

    it('ne cree rien si la limite d\'envois est atteinte', function (): void {
        config(['evg.invitations_per_day' => 0]);
        ($this->approve)(($this->request)())->assertTooManyRequests();
        expect(Participant::count())->toBe(0)->and(JoinRequest::count())->toBe(1);
    });

    it('refuse en effacant la demande', function (): void {
        $request = ($this->request)();
        $this->actingAs($this->user)->deleteJson("$this->url/join-requests/$request->id")->assertNoContent();
        expect(JoinRequest::count())->toBe(0)->and(Participant::count())->toBe(0);
    });

    it('reste cache a un co-organisateur sans permission, et aux autres evenements', function (): void {
        $request = ($this->request)();
        $helper = User::factory()->create();
        $this->event->members()->create(['user_id' => $helper->id, 'role' => EventRole::CoOrganizer]);
        $this->actingAs($helper)->getJson("$this->url/join-requests")->assertForbidden();

        $other = Event::factory()->withMember($this->user)->create();
        $this->actingAs($this->user)->postJson("/api/v1/events/$other->id/join-requests/$request->id/approve")->assertNotFound();
    });

    it('oublie les demandes sans reponse et les liens expires', function (): void {
        ($this->request)()->forceFill(['created_at' => now()->subDays(91)])->save();
        ($this->link)(['expires_at' => now()->subDay()]);
        $this->artisan('model:prune', ['--model' => [JoinLink::class, JoinRequest::class]]);
        expect(JoinRequest::count())->toBe(0)->and(JoinLink::count())->toBe(0);
    });
});
