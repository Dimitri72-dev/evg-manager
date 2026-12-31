<?php

declare(strict_types=1);

namespace App\Modules\Poll\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\Participant;
use App\Modules\Poll\Actions\CountAnonymousPolls;
use App\Modules\Poll\Models\Poll;
use App\Modules\Poll\Models\PollOption;
use App\Modules\Poll\Models\PollVote;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Collection;

/**
 * Sondages, avec les seuls resultats que leur lecteur peut connaitre.
 */
final readonly class PollList
{
    public function __construct(private CountAnonymousPolls $countAnonymous) {}

    /**
     * Tous les sondages, pour les organisateurs : avec les votants, sauf si le vote est anonyme.
     *
     * @param  Participant|null  $voter  fiche de l'organisateur qui consulte
     * @return list<array<string, mixed>>
     */
    public function forOrganizers(Event $event, ?Participant $voter): array
    {
        return array_values($this->load($event->id, Visibility::cases())->map(fn (Poll $poll): array => [
            ...$this->present($poll, $voter, showsLiveResults: true),
            'visibility' => $poll->visibility,
            'is_editable' => ! $poll->isClosed() && $poll->votes->isEmpty(),
            'voters' => $poll->is_anonymous ? null : $this->names($poll),
        ])->all());
    }

    /**
     * Sondages ouverts a ce participant. Les noms des autres votants n'y figurent jamais.
     *
     * @return list<array<string, mixed>>
     */
    public function forGuest(Participant $participant): array
    {
        return array_values($this->load($participant->event_id, Visibility::visibleTo($participant->is_honoree))
            ->map(fn (Poll $poll): array => $this->present(
                $poll,
                $participant,
                // Voir les resultats avant de voter influencerait le vote.
                showsLiveResults: $poll->isClosed() || $poll->votes->contains('participant_id', $participant->id),
            ))->all());
    }

    /**
     * Charge les sondages, ouverts d'abord, apres avoir depouille ceux qui doivent l'etre.
     *
     * @param  list<Visibility>  $visibilities
     * @return Collection<int, Poll>
     */
    private function load(string $eventId, array $visibilities): Collection
    {
        $this->countAnonymous->handle($eventId);

        return Poll::where('event_id', $eventId)->whereIn('visibility', $visibilities)
            ->with(['options', 'votes.participant'])->latest()->latest('id')->get()
            ->sortBy(fn (Poll $poll): bool => $poll->isClosed())->values();
    }

    /**
     * Partie commune : question, choix, vote du lecteur et totaux autorises.
     *
     * @return array<string, mixed>
     */
    private function present(Poll $poll, ?Participant $voter, bool $showsLiveResults): array
    {
        $mine = $poll->votes->where('participant_id', $voter?->id);

        return [
            'id' => $poll->id,
            'question' => $poll->question,
            'is_multiple' => $poll->is_multiple,
            'is_anonymous' => $poll->is_anonymous,
            'closes_at' => $poll->closes_at?->toIso8601ZuluString(),
            'is_closed' => $poll->isClosed(),
            'voters_count' => $poll->final_voters_count ?? $poll->votes->unique('participant_id')->count(),
            'options' => $poll->options->map(fn (PollOption $option): array => [
                'id' => $option->id,
                'label' => $option->label,
                // Anonyme : seulement le total fige a la cloture, sinon l'evolution trahirait chaque vote.
                'votes_count' => match (true) {
                    $poll->is_anonymous => $option->final_votes_count,
                    $showsLiveResults => $poll->votes->where('poll_option_id', $option->id)->count(),
                    default => null,
                },
            ])->all(),
            'has_voted' => $mine->isNotEmpty(),
            // Anonyme : jamais relu, car un organisateur peut ouvrir l'espace d'un participant avec un lien prive.
            'my_option_ids' => $poll->is_anonymous ? [] : $mine->pluck('poll_option_id')->values()->all(),
        ];
    }

    /**
     * Votants d'un sondage nominatif, par choix.
     *
     * @return array<string, list<string>>
     */
    private function names(Poll $poll): array
    {
        return $poll->options->mapWithKeys(fn (PollOption $option): array => [
            $option->id => array_values($poll->votes->where('poll_option_id', $option->id)
                ->map(fn (PollVote $vote): string => $vote->participant->display_name)->sort()->all()),
        ])->all();
    }
}
