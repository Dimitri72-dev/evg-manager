<?php

declare(strict_types=1);

namespace App\Modules\Poll\Actions;

use App\Modules\Poll\Models\Poll;
use App\Modules\Poll\Models\PollOption;

/**
 * Depouille les sondages anonymes clos : fige les totaux, puis efface le lien entre votes et personnes.
 */
final readonly class CountAnonymousPolls
{
    /** En dessous, le detail trahirait les votes : seul le nombre de votants est conserve. */
    public const MIN_VOTERS = 3;

    public function __construct(private PollLock $lock) {}

    /**
     * Traite les sondages en attente, d'un evenement ou de tous. A appeler avant toute lecture de resultats.
     */
    public function handle(?string $eventId = null): void
    {
        Poll::where('is_anonymous', true)->whereNull('final_voters_count')->where('closes_at', '<=', now())
            ->when($eventId !== null, fn ($query) => $query->where('event_id', $eventId))
            ->get()->each(fn (Poll $poll) => $this->lock->run($poll, $this->count(...)));
    }

    /**
     * Depouille un sondage verrouille, sauf si une autre requete vient de le faire.
     */
    private function count(Poll $poll): void
    {
        if ($poll->final_voters_count !== null || ! $poll->isClosed()) {
            return;
        }
        $votes = $poll->votes()->get();
        $voters = $votes->unique('participant_id')->count();

        if ($voters >= self::MIN_VOTERS) {
            $poll->options->each(fn (PollOption $option): bool => $option->update([
                'final_votes_count' => $votes->where('poll_option_id', $option->id)->count(),
            ]));
        }
        $poll->update(['final_voters_count' => $voters]);
        $poll->votes()->delete();
    }
}
