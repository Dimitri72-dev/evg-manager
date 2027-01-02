<?php

declare(strict_types=1);

namespace App\Modules\Planning\Queries;

use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Collection;

/**
 * Etapes du planning qu'un participant a le droit de voir.
 */
final readonly class GuestSchedule
{
    public function __construct(private VisibleSchedule $schedule) {}

    /**
     * Liste les etapes, dans l'ordre chronologique.
     *
     * @return Collection<int, ScheduleItem>
     */
    public function handle(Participant $participant): Collection
    {
        return $this->schedule->handle($participant->event_id, Visibility::visibleTo($participant->is_honoree));
    }
}
