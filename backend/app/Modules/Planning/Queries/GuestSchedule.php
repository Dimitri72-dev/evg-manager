<?php

declare(strict_types=1);

namespace App\Modules\Planning\Queries;

use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Etapes du planning qu'un participant a le droit de voir.
 */
final readonly class GuestSchedule
{
    /**
     * Exige que l'etape et son activite soient toutes deux visibles : la plus restrictive l'emporte.
     *
     * Le filtre est dans la requete : une surprise n'est jamais chargee pour le futur marie.
     *
     * @return Collection<int, ScheduleItem>
     */
    public function handle(Participant $participant): Collection
    {
        $visibilities = Visibility::visibleTo($participant->is_honoree);

        return ScheduleItem::where('event_id', $participant->event_id)
            ->whereIn('visibility', $visibilities)
            ->where(fn (Builder $query) => $query
                ->whereNull('activity_id')
                ->orWhereHas('activity', fn (Builder $activity) => $activity
                    ->whereIn('visibility', $visibilities)
                    ->where('booking_status', '!=', BookingStatus::Cancelled)))
            ->with('activity')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }
}
