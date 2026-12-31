<?php

declare(strict_types=1);

namespace App\Modules\Transport\Actions;

use App\Modules\Participant\Models\Participant;
use App\Modules\Transport\Models\Trip;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Inscrit un passager, s'il reste une place.
 */
final readonly class TakeSeat
{
    public function __construct(private TripLock $lock) {}

    /**
     * Sans effet si la personne est deja inscrite.
     *
     * @throws ConflictHttpException
     */
    public function handle(Trip $trip, Participant $participant): void
    {
        $this->lock->run($trip, function (Trip $trip) use ($participant): void {
            if ($trip->passengers()->where('participant_id', $participant->id)->exists()) {
                return;
            }
            if ($trip->driver_id === $participant->id) {
                throw new ConflictHttpException(__('transport.already_driving'));
            }
            if ($trip->passengers()->count() >= $trip->seats) {
                throw new ConflictHttpException(__('transport.full'));
            }
            $trip->passengers()->create(['event_id' => $trip->event_id, 'participant_id' => $participant->id]);
        });
    }
}
