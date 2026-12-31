<?php

declare(strict_types=1);

namespace App\Modules\Planning\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Planning\Models\ScheduleItem;

/**
 * Conserve l'heure locale des etapes quand le fuseau de l'evenement change : 09h00 reste 09h00.
 */
final readonly class ShiftSchedule
{
    /**
     * Recalcule les instants dans le nouveau fuseau de l'evenement.
     */
    public function handle(Event $event, string $previousTimezone): void
    {
        $event->scheduleItems()->get()->each(function (ScheduleItem $item) use ($event, $previousTimezone): void {
            $start = $item->starts_at->setTimezone($previousTimezone)->shiftTimezone($event->timezone)->utc();
            $end = $item->ends_at?->setTimezone($previousTimezone)->shiftTimezone($event->timezone)->utc();

            // Un changement d'heure peut inverser deux heures tres proches.
            $item->update(['starts_at' => $start, 'ends_at' => $end?->max($start)]);
        });
    }
}
