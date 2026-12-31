<?php

declare(strict_types=1);

namespace App\Modules\Transport\Queries;

use App\Modules\Participant\Models\Participant;
use App\Modules\Transport\Models\Trip;
use App\Modules\Transport\Models\TripPassenger;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Builder;

/**
 * Trajets qu'un participant a le droit de voir.
 */
final readonly class GuestTrips
{
    /**
     * Trajets visibles. Un trajet cache n'existe pas pour lui.
     *
     * @return Builder<Trip>
     */
    public function query(Participant $participant): Builder
    {
        return Trip::where('event_id', $participant->event_id)->whereIn('visibility', Visibility::visibleTo($participant->is_honoree));
    }

    /**
     * Le conducteur est nomme, pour savoir avec qui l'on part ; lui seul voit le nom de ses passagers.
     *
     * @return list<array<string, mixed>>
     */
    public function handle(Participant $participant): array
    {
        return array_values($this->query($participant)->with(['driver', 'passengers.participant'])
            ->orderBy('departs_at')->orderBy('id')->get()
            ->map(fn (Trip $trip): array => [
                'id' => $trip->id,
                'label' => $trip->label,
                'departs_at' => $trip->departs_at?->toIso8601ZuluString(),
                'departure_address' => $trip->departure_address,
                'arrival_address' => $trip->arrival_address,
                'meeting_point' => $trip->meeting_point,
                'driver' => $trip->driver?->display_name,
                'seats_left' => $trip->seats - $trip->passengers->count(),
                'is_departed' => $trip->departs_at?->isPast() ?? false,
                'is_driver' => $trip->driver_id === $participant->id,
                'is_passenger' => $trip->passengers->contains('participant_id', $participant->id),
                'passengers' => $trip->driver_id === $participant->id
                    ? $trip->passengers->map(fn (TripPassenger $passenger): string => $passenger->participant->display_name)->sort()->values()->all()
                    : null,
            ])->all());
    }
}
