<?php

declare(strict_types=1);

use App\Modules\Availability\Enums\Answer;
use App\Modules\Availability\Models\DateAnswer;
use App\Modules\Availability\Models\DateOption;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;

beforeEach(function (): void {
    $this->travelTo('2027-05-01 12:00');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->withMember($this->user)->create(['timezone' => 'Europe/Paris', 'starts_at' => null, 'ends_at' => null]);
    $this->alice = Participant::factory()->for($this->event)->create(['display_name' => 'Alice', 'user_id' => $this->user->id]);
    $this->url = "/api/v1/events/{$this->event->id}/date-options";
    $this->option = fn (string $start, ?string $end = null): DateOption => DateOption::factory()->for($this->event)->create(['starts_on' => $start, 'ends_on' => $end ?? $start]);
    $this->person = fn (string $name, array $fields = []): Participant => Participant::factory()->for($this->event)->create(['display_name' => $name, ...$fields]);
    $this->answer = fn (DateOption $option, Participant $person, Answer $answer) => $option->answers()
        ->create(['event_id' => $option->event_id, 'participant_id' => $person->id, 'answer' => $answer]);
    $this->asGuest = function (array $fields = []): Participant {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $participant = Participant::factory()->for($this->event)->withToken('jeton')->create(['display_name' => 'Zoe', ...$fields]);
        $this->withHeader('Origin', 'http://localhost:5173')->withCredentials()->withCookie(AuthenticateGuest::COOKIE, 'jeton');

        return $participant;
    };
    // Dates mises en evidence.
    $this->best = fn (): array => collect($this->getJson($this->url)->assertOk()->json('data.options'))->where('is_best', true)->pluck('starts_on')->all();
});

it('propose des dates, y repond et les retire', function (): void {
    $id = $this->postJson($this->url, ['starts_on' => '2027-06-12', 'ends_on' => '2027-06-13'])->assertCreated()->json('data.id');
    $this->postJson($this->url, ['starts_on' => '2027-06-05'])->assertCreated();
    $this->putJson("$this->url/$id/answer", ['answer' => 'maybe'])->assertNoContent();
    $this->putJson("$this->url/$id/answer", ['answer' => 'yes'])->assertNoContent();

    $this->getJson($this->url)->assertExactJson(['data' => [
        'is_date_set' => false,
        'awaiting' => [],
        'options' => [
            ['id' => DateOption::firstWhere('starts_on', '2027-06-05')->id, 'starts_on' => '2027-06-05', 'ends_on' => '2027-06-05', 'names' => ['yes' => [], 'maybe' => [], 'no' => []], 'honoree_answer' => null, 'my_answer' => null, 'is_best' => false],
            ['id' => $id, 'starts_on' => '2027-06-12', 'ends_on' => '2027-06-13', 'names' => ['yes' => ['Alice'], 'maybe' => [], 'no' => []], 'honoree_answer' => null, 'my_answer' => 'yes', 'is_best' => true],
        ],
    ]]);
    $this->deleteJson("$this->url/$id")->assertNoContent();
    expect(DateAnswer::count())->toBe(0);
});

it('refuse une date invalide', function (array $input, string $field): void {
    ($this->option)('2027-06-12', '2027-06-13');
    $this->postJson($this->url, $input)->assertJsonValidationErrors($field);
})->with([
    'absente' => [[], 'starts_on'],
    'passee' => [['starts_on' => '2027-04-30'], 'starts_on'],
    'fin avant debut' => [['starts_on' => '2027-06-12', 'ends_on' => '2027-06-11'], 'ends_on'],
    'deja proposee' => [['starts_on' => '2027-06-12', 'ends_on' => '2027-06-13'], 'starts_on'],
]);

it('met en evidence la date qui convient au plus grand nombre', function (): void {
    [$first, $second, $third] = [($this->option)('2027-06-01'), ($this->option)('2027-06-02'), ($this->option)('2027-06-03')];
    expect(($this->best)())->toBe([]);

    $bob = ($this->person)('Bob');
    ($this->answer)($first, $this->alice, Answer::Yes);
    ($this->answer)($second, $bob, Answer::Yes);
    expect(($this->best)())->toBe(['2027-06-01', '2027-06-02']);
    // Un "peut-etre" departage deux dates.
    ($this->answer)($second, $this->alice, Answer::Maybe);
    expect(($this->best)())->toBe(['2027-06-02']);
    // Un "oui" de plus compte davantage que plusieurs "peut-etre".
    ($this->answer)($third, $this->alice, Answer::Yes);
    ($this->answer)($third, $bob, Answer::Yes);
    expect(($this->best)())->toBe(['2027-06-03']);
});

it('ecarte une date impossible pour le futur marie, et ignore ceux qui ne viennent pas', function (): void {
    [$first, $second] = [($this->option)('2027-06-01'), ($this->option)('2027-06-02')];
    $honoree = ($this->person)('Marie', ['is_honoree' => true]);
    $absent = ($this->person)('Absent', ['status' => ParticipantStatus::Declined]);
    ($this->person)('Silencieux');
    ($this->answer)($first, $this->alice, Answer::Yes);
    ($this->answer)($first, $honoree, Answer::No);
    ($this->answer)($second, $absent, Answer::Yes);

    expect(($this->best)())->toBe([]);
    $this->getJson($this->url)->assertJsonPath('data.options.0.honoree_answer', 'no')
        ->assertJsonPath('data.options.1.names.yes', [])->assertJsonPath('data.awaiting', ['Silencieux']);
});

it('laisse un participant repondre sans voir les autres', function (bool $isHonoree): void {
    $option = ($this->option)('2027-06-12', '2027-06-13');
    ($this->answer)($option, $this->alice, Answer::No);
    ($this->asGuest)(['is_honoree' => $isHonoree]);

    $this->getJson('/api/v1/guest/date-options')->assertExactJson(['data' => [['id' => $option->id, 'starts_on' => '2027-06-12', 'ends_on' => '2027-06-13', 'my_answer' => null]]]);
    $this->putJson("/api/v1/guest/date-options/$option->id/answer", ['answer' => 'peut-etre'])->assertJsonValidationErrors('answer');
    $this->putJson("/api/v1/guest/date-options/$option->id/answer", ['answer' => 'yes'])->assertOk()->assertJsonPath('data.0.my_answer', 'yes');
    expect(DateAnswer::count())->toBe(2);
})->with(['participant' => false, 'futur marie' => true]);

it('refuse la date d\'un autre evenement', function (): void {
    $foreign = DateOption::factory()->create();
    ($this->asGuest)();
    $this->putJson("/api/v1/guest/date-options/$foreign->id/answer", ['answer' => 'yes'])->assertNotFound();
    $this->putJson("$this->url/$foreign->id/answer", ['answer' => 'yes'])->assertNotFound();
    $this->deleteJson("$this->url/$foreign->id")->assertNotFound();
});

it('ne demande plus rien une fois la date fixee', function (): void {
    $option = ($this->option)('2027-06-12');
    $this->event->update(['starts_at' => '2027-06-12 09:00']);
    ($this->asGuest)();

    $this->getJson('/api/v1/guest/date-options')->assertExactJson(['data' => []]);
    $this->putJson("/api/v1/guest/date-options/$option->id/answer", ['answer' => 'yes'])->assertConflict();
    $this->getJson($this->url)->assertJsonPath('data.is_date_set', true)->assertJsonCount(1, 'data.options');
});

it('disparait avec l\'evenement', function (): void {
    ($this->answer)(($this->option)('2027-06-12'), $this->alice, Answer::Yes);
    $this->deleteJson("/api/v1/events/{$this->event->id}", ['name' => $this->event->name])->assertNoContent();
    expect(DateOption::count())->toBe(0)->and(DateAnswer::count())->toBe(0);
});
