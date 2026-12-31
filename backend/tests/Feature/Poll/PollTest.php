<?php

declare(strict_types=1);

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\Poll\Actions\CastVote;
use App\Modules\Poll\Actions\CountAnonymousPolls;
use App\Modules\Poll\Models\Poll;
use App\Modules\Poll\Models\PollVote;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditLog;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->travelTo('2027-05-01 12:00');
    $this->user = User::factory()->create(['name' => 'Alice']);
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['timezone' => 'Europe/Paris']);
    $this->alice = Participant::factory()->for($this->event)->create(['display_name' => 'Alice', 'user_id' => $this->user->id]);
    $this->url = "/api/v1/events/{$this->event->id}/polls";
    $this->input = [
        'question' => 'Quel restaurant ?', 'options' => ['Pizza', 'Sushi', 'Tacos'], 'is_multiple' => false,
        'is_anonymous' => false, 'visibility' => 'participants', 'closes_at' => null,
    ];
    $this->poll = fn (array $fields = []): Poll => Poll::factory()->for($this->event)->create($fields);
    $this->person = fn (string $name, array $fields = []): Participant => Participant::factory()->for($this->event)->create(['display_name' => $name, ...$fields]);
    // Fait voter un participant pour le choix de ce rang.
    $this->cast = fn (Poll $poll, Participant $participant, int $index = 0) => app(CastVote::class)->handle($poll, $participant, [$poll->options[$index]->id]);
    // Ouvre l'espace d'un participant.
    $this->asGuest = function (Participant $participant): void {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $secret = "jeton-$participant->id";
        $participant->accessTokens()->create(['event_id' => $participant->event_id, 'token_hash' => hash('sha256', $secret), 'expires_at' => now()->addYear()]);
        $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, $secret);
    };
    // Totaux par choix vus par l'organisateur.
    $this->results = fn (): array => array_column($this->getJson($this->url)->assertOk()->json('data.0.options'), 'votes_count', 'label');
});

describe('organisation', function (): void {
    it('cree, remplace et supprime un sondage', function (): void {
        $id = $this->postJson($this->url, [...$this->input, 'closes_at' => '2027-05-02T20:00'])->assertCreated()->json('data.id');
        $this->getJson($this->url)
            ->assertJsonPath('data.0.closes_at', '2027-05-02T18:00:00Z')
            ->assertJsonPath('data.0.options.*.label', ['Pizza', 'Sushi', 'Tacos'])
            ->assertJsonPath('data.0.is_editable', true);

        $this->putJson("$this->url/$id", [...$this->input, 'options' => ['Tacos', 'Pizza']])->assertNoContent();
        expect(($this->results)())->toBe(['Tacos' => 0, 'Pizza' => 0]);
        $this->deleteJson("$this->url/$id")->assertNoContent();
        expect(Poll::count())->toBe(0);
    });

    it('refuse une saisie invalide', function (array $fields, string $error): void {
        $this->postJson($this->url, [...$this->input, ...$fields])->assertJsonValidationErrors($error);
    })->with([
        'un seul choix' => [['options' => ['Pizza']], 'options'],
        'choix en double' => [['options' => ['Pizza', 'pizza']], 'options.0'],
        'date passee' => [['closes_at' => '2027-05-01T13:00'], 'closes_at'],
        'anonymat absent' => [['is_anonymous' => null], 'is_anonymous'],
        'visibilite inconnue' => [['visibility' => 'x'], 'visibility'],
    ]);

    it('fige la question et les choix des le premier vote', function (): void {
        $poll = ($this->poll)();
        ($this->cast)($poll, $this->alice);

        $this->putJson("$this->url/$poll->id", [...$this->input, 'is_anonymous' => true])->assertConflict();
        $this->getJson($this->url)->assertJsonPath('data.0.is_editable', false);
    });

    it('se clot et se rouvre, si le vote est nominatif', function (): void {
        $poll = ($this->poll)();
        $this->postJson("$this->url/$poll->id/close")->assertNoContent();
        $this->putJson("$this->url/$poll->id/vote", ['option_ids' => []])->assertConflict();
        $this->putJson("$this->url/$poll->id/deadline", ['closes_at' => '2027-04-01T10:00'])->assertJsonValidationErrors('closes_at');
        $this->putJson("$this->url/$poll->id/deadline", ['closes_at' => null])->assertNoContent();
        $this->putJson("$this->url/$poll->id/vote", ['option_ids' => [$poll->options[0]->id]])->assertNoContent();
    });
});

describe('vote', function (): void {
    it('se modifie et se retire jusqu\'a la cloture', function (): void {
        $poll = ($this->poll)(['closes_at' => now()->addDay()]);
        [$pizza, $sushi] = $poll->options->pluck('id')->all();
        $vote = fn (array $ids) => $this->putJson("$this->url/$poll->id/vote", ['option_ids' => $ids]);

        $vote([$pizza])->assertNoContent();
        $vote([$sushi])->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('data.0.my_option_ids', [$sushi])->assertJsonPath('data.0.voters', [$pizza => [], $sushi => ['Alice']]);
        $vote([$pizza, $sushi])->assertJsonValidationErrors('option_ids');
        $vote([])->assertNoContent();
        expect(PollVote::count())->toBe(0);

        $this->travel(1)->days();
        $vote([$pizza])->assertConflict();
    });

    it('accepte plusieurs choix si le sondage le permet, et compte les votants une fois', function (): void {
        $poll = ($this->poll)(['is_multiple' => true]);
        $this->putJson("$this->url/$poll->id/vote", ['option_ids' => $poll->options->pluck('id')->all()])->assertNoContent();
        expect(($this->results)())->toBe(['Pizza' => 1, 'Sushi' => 1]);
        $this->getJson($this->url)->assertJsonPath('data.0.voters_count', 1);
    });

    it('disparait avec l\'evenement', function (): void {
        ($this->cast)(($this->poll)(), $this->alice);
        $this->deleteJson("/api/v1/events/{$this->event->id}", ['name' => $this->event->name])->assertNoContent();
        expect(Poll::count())->toBe(0)->and(PollVote::count())->toBe(0);
    });

    it('refuse le choix d\'un autre sondage, jusque dans la base', function (): void {
        $poll = ($this->poll)();
        $foreign = Poll::factory()->create()->options[0]->id;
        $this->putJson("$this->url/$poll->id/vote", ['option_ids' => [$foreign]])->assertJsonValidationErrors('option_ids');

        expect(fn () => PollVote::create([
            'event_id' => $this->event->id, 'poll_id' => $poll->id, 'poll_option_id' => $foreign, 'participant_id' => $this->alice->id,
        ]))->toThrow(QueryException::class);
    });
});

describe('espace participant', function (): void {
    it('montre les totaux apres le vote, sans jamais nommer les votants', function (): void {
        $poll = ($this->poll)();
        ($this->cast)($poll, $this->alice);
        ($this->asGuest)(($this->person)('Zoe'));

        $this->getJson('/api/v1/guest/polls')->assertOk()->assertJsonPath('data.0.options.*.votes_count', [null, null]);
        $response = $this->putJson("/api/v1/guest/polls/$poll->id/vote", ['option_ids' => [$poll->options[1]->id]])->assertOk()
            ->assertJsonPath('data.0.options.*.votes_count', [1, 1])
            ->assertJsonPath('data.0.my_option_ids', [$poll->options[1]->id]);
        expect($response->getContent())->not->toContain('Alice', 'voters"', 'visibility');
    });

    it('cache au futur marie et aux participants ce qui ne les regarde pas', function (bool $isHonoree, array $expected): void {
        foreach (Visibility::cases() as $visibility) {
            ($this->poll)(['question' => $visibility->value, 'visibility' => $visibility]);
        }
        ($this->asGuest)(($this->person)('Bob', ['is_honoree' => $isHonoree]));

        expect($this->getJson('/api/v1/guest/polls')->json('data.*.question'))->toEqualCanonicalizing($expected);
        foreach (Poll::all() as $poll) {
            $this->putJson("/api/v1/guest/polls/$poll->id/vote", ['option_ids' => []])
                ->assertStatus(in_array($poll->question, $expected, true) ? 200 : 404);
        }
    })->with([
        'participant' => [false, ['participants', 'everyone']],
        'futur marie' => [true, ['everyone']],
    ]);

    it('refuse le sondage d\'un autre evenement', function (): void {
        $foreign = Poll::factory()->create(['visibility' => Visibility::Everyone]);
        ($this->asGuest)(($this->person)('Zoe'));
        $this->putJson("/api/v1/guest/polls/$foreign->id/vote", ['option_ids' => []])->assertNotFound();
    });
});

describe('anonymat', function (): void {
    beforeEach(function (): void {
        $this->secret = ($this->poll)(['is_anonymous' => true]);
        $this->people = array_map($this->person, ['Bilal', 'Chloe', 'Dan']);
    });

    it('ne montre que le nombre de votants pendant le vote', function (): void {
        ($this->cast)($this->secret, $this->people[0]);

        $response = $this->getJson($this->url)->assertJsonPath('data.0.voters_count', 1)->assertJsonPath('data.0.voters', null)
            ->assertJsonPath('data.0.my_option_ids', []);
        expect(($this->results)())->toBe(['Pizza' => null, 'Sushi' => null])
            ->and($response->getContent())->not->toContain('Bilal', $this->people[0]->id);

        ($this->asGuest)($this->people[0]);
        $this->getJson('/api/v1/guest/polls')->assertJsonPath('data.0.options.*.votes_count', [null, null])
            ->assertJsonPath('data.0.has_voted', true)
            // Un organisateur peut ouvrir cet espace avec un nouveau lien : le choix n'y figure pas.
            ->assertJsonPath('data.0.my_option_ids', []);
    });

    it('fige les totaux a la cloture et efface les votes', function (): void {
        ($this->cast)($this->secret, $this->people[0]);
        ($this->cast)($this->secret, $this->people[1]);
        ($this->cast)($this->secret, $this->people[2], 1);
        $this->postJson("$this->url/{$this->secret->id}/close")->assertNoContent();

        expect(($this->results)())->toBe(['Pizza' => 2, 'Sushi' => 1])->and(PollVote::count())->toBe(0);
        // Supprimer un votant ne change plus rien : son vote ne peut pas etre deduit.
        $this->people[2]->delete();
        expect(($this->results)())->toBe(['Pizza' => 2, 'Sushi' => 1]);
        $this->putJson("$this->url/{$this->secret->id}/deadline", ['closes_at' => null])->assertConflict();
    });

    it('ne detaille pas un depouillement de moins de trois votants', function (): void {
        ($this->cast)($this->secret, $this->people[0]);
        ($this->cast)($this->secret, $this->people[1]);
        $this->postJson("$this->url/{$this->secret->id}/close");

        expect(($this->results)())->toBe(['Pizza' => null, 'Sushi' => null]);
        $this->getJson($this->url)->assertJsonPath('data.0.voters_count', 2);
    });

    it('efface les votes a l\'echeance, meme sans consultation, et n\'en garde aucune trace', function (): void {
        $this->secret->update(['closes_at' => now()->addHour()]);
        ($this->cast)($this->secret, $this->people[0]);
        app(CountAnonymousPolls::class)->handle();
        expect(PollVote::count())->toBe(1);

        $this->travel(1)->hours();
        $this->artisan('schedule:test', ['--name' => 'count-anonymous-polls']);
        expect(PollVote::count())->toBe(0)->and(AuditLog::where('action', 'like', 'poll%')->count())->toBe(0);
    });
});
