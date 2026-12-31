<?php

declare(strict_types=1);

namespace App\Modules\Poll\Actions;

use App\Modules\Poll\Models\Poll;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Clot un sondage, ou change sa date limite.
 */
final readonly class SetPollDeadline
{
    public function __construct(private PollLock $lock) {}

    /**
     * Fixe la date limite, ou la retire ; une date passee clot le sondage.
     *
     * Un sondage anonyme clos ne se rouvre pas : comparer deux depouillements revelerait un vote.
     *
     * @throws ConflictHttpException
     */
    public function handle(Poll $poll, ?CarbonImmutable $closesAt): void
    {
        $this->lock->run($poll, function (Poll $poll) use ($closesAt): void {
            if ($poll->is_anonymous && $poll->isClosed()) {
                throw new ConflictHttpException(__('poll.anonymous_closed'));
            }
            $poll->update(['closes_at' => $closesAt]);
        });
    }
}
