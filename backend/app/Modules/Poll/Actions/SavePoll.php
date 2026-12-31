<?php

declare(strict_types=1);

namespace App\Modules\Poll\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Poll\Models\Poll;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Cree un sondage, ou le remplace tant que personne n'a vote.
 */
final readonly class SavePoll
{
    private const MAX_PER_EVENT = 50;

    public function __construct(private PollLock $lock) {}

    /**
     * Cree un sondage.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $labels  choix, dans l'ordre
     */
    public function create(Event $event, array $data, array $labels): Poll
    {
        if ($event->polls()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('poll.too_many'));
        }

        return DB::transaction(function () use ($event, $data, $labels): Poll {
            $poll = $event->polls()->create($data);
            $this->replaceOptions($poll, $labels);

            return $poll;
        });
    }

    /**
     * Remplace un sondage. Apres un premier vote, changer la question ou l'anonymat trahirait les votants.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $labels
     */
    public function replace(Poll $poll, array $data, array $labels): void
    {
        $this->lock->run($poll, function (Poll $poll) use ($data, $labels): void {
            if ($poll->isClosed() || $poll->votes()->exists()) {
                throw new ConflictHttpException(__('poll.locked'));
            }
            $poll->update($data);
            $this->replaceOptions($poll, $labels);
        });
    }

    /**
     * Ecrit les choix.
     *
     * @param  list<string>  $labels
     */
    private function replaceOptions(Poll $poll, array $labels): void
    {
        $poll->options()->delete();
        $poll->options()->createMany(array_map(
            fn (string $label, int $position): array => ['label' => $label, 'position' => $position],
            $labels,
            array_keys($labels),
        ));
    }
}
