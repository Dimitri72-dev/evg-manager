<?php

declare(strict_types=1);

namespace App\Modules\Poll\Actions;

use App\Modules\Participant\Models\Participant;
use App\Modules\Poll\Models\Poll;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Enregistre le vote d'un participant.
 */
final readonly class CastVote
{
    public function __construct(private PollLock $lock) {}

    /**
     * Remplace le vote precedent ; une liste vide le retire. Rien n'est consigne au journal d'audit.
     *
     * @param  list<string>  $optionIds
     *
     * @throws ConflictHttpException sondage clos
     * @throws ValidationException choix inconnu ou trop nombreux
     */
    public function handle(Poll $poll, Participant $participant, array $optionIds): void
    {
        $this->lock->run($poll, function (Poll $poll) use ($participant, $optionIds): void {
            if ($poll->isClosed()) {
                throw new ConflictHttpException(__('poll.closed'));
            }
            if (array_diff($optionIds, $poll->options()->pluck('id')->all()) !== []) {
                throw ValidationException::withMessages(['option_ids' => __('validation.in')]);
            }
            if (! $poll->is_multiple && count($optionIds) > 1) {
                throw ValidationException::withMessages(['option_ids' => __('poll.single_choice')]);
            }

            $poll->votes()->where('participant_id', $participant->id)->delete();
            $poll->votes()->createMany(array_map(fn (string $id): array => [
                'event_id' => $poll->event_id,
                'poll_option_id' => $id,
                'participant_id' => $participant->id,
            ], $optionIds));
        });
    }
}
