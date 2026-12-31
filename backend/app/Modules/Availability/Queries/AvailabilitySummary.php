<?php

declare(strict_types=1);

namespace App\Modules\Availability\Queries;

use App\Modules\Availability\Enums\Answer;
use App\Modules\Availability\Models\DateAnswer;
use App\Modules\Availability\Models\DateOption;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Synthese des disponibilites, pour les organisateurs.
 */
final readonly class AvailabilitySummary
{
    /**
     * Reponses par date candidate. Ceux qui ne viennent pas ne comptent pas.
     *
     * @return array{is_date_set: bool, options: list<array<string, mixed>>, awaiting: list<string>}
     */
    public function handle(Event $event, User $user): array
    {
        $participants = $event->participants()->orderBy('display_name')->orderBy('id')->get()->keyBy('id');
        $expected = $participants->where('status', '!==', ParticipantStatus::Declined);
        $options = $event->dateOptions()->with('answers')->orderBy('starts_on')->orderBy('ends_on')->get();
        $mine = $participants->firstWhere('user_id', $user->id);
        $answered = $options->flatMap(fn (DateOption $option) => $option->answers->pluck('participant_id'))->unique();

        $rows = array_values($options->map(fn (DateOption $option): array => [
            'id' => $option->id,
            'starts_on' => $option->starts_on->toDateString(),
            'ends_on' => $option->ends_on->toDateString(),
            'names' => $this->names($option, $expected),
            'honoree_answer' => $this->answerOf($option, $participants->firstWhere('is_honoree', true)),
            'my_answer' => $this->answerOf($option, $mine),
        ])->all());
        $best = $this->bestScore($rows);

        return [
            'is_date_set' => $event->starts_at !== null,
            'options' => array_map(fn (array $row): array => [...$row, 'is_best' => $best !== null && $this->score($row) === $best], $rows),
            'awaiting' => array_values($expected->whereNotIn('id', $answered)->map(fn (Participant $person): string => $person->display_name)->all()),
        ];
    }

    /**
     * Noms par reponse, dans l'ordre alphabetique.
     *
     * @param  Collection<string, Participant>  $expected
     * @return array<string, list<string>>
     */
    private function names(DateOption $option, Collection $expected): array
    {
        $answers = $option->answers->keyBy('participant_id');
        $names = [];
        foreach (Answer::cases() as $answer) {
            $names[$answer->value] = array_values($expected
                ->filter(fn (Participant $person): bool => $answers->get($person->id)?->answer === $answer)
                ->map(fn (Participant $person): string => $person->display_name)->all());
        }

        return $names;
    }

    /**
     * Reponse d'une personne a cette date, ou null.
     */
    private function answerOf(DateOption $option, ?Participant $person): ?Answer
    {
        return $option->answers->first(fn (DateAnswer $answer): bool => $answer->participant_id === $person?->id)?->answer;
    }

    /**
     * Score a battre : le plus de "oui", puis de "peut-etre" ; a egalite, plusieurs dates sont les meilleures.
     *
     * @param  list<array{names: array<string, list<string>>, honoree_answer: Answer|null, ...}>  $rows
     * @return array{int, int}|null
     */
    private function bestScore(array $rows): ?array
    {
        return collect($rows)->map($this->score(...))->filter()->sortDesc()->first();
    }

    /**
     * Score d'une date, ou null si personne n'est disponible ou si le futur marie ne l'est pas.
     *
     * @param  array{names: array<string, list<string>>, honoree_answer: Answer|null, ...}  $row
     * @return array{int, int}|null
     */
    private function score(array $row): ?array
    {
        $yes = count($row['names'][Answer::Yes->value]);

        return $yes === 0 || $row['honoree_answer'] === Answer::No ? null : [$yes, count($row['names'][Answer::Maybe->value])];
    }
}
