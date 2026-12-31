<?php

declare(strict_types=1);

namespace App\Modules\Transport\Actions;

use App\Modules\Transport\Models\Trip;
use Illuminate\Validation\ValidationException;

/**
 * Remplace la fiche d'un trajet, sans toucher aux passagers.
 */
final readonly class UpdateTrip
{
    public function __construct(private TripLock $lock) {}

    /**
     * Enregistre la fiche, si les passagers deja inscrits gardent leur place.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function handle(Trip $trip, array $data): void
    {
        $this->lock->run($trip, function (Trip $trip) use ($data): void {
            $trip->fill($data);
            $taken = $trip->passengers()->count();
            if ($taken > $trip->seats) {
                throw ValidationException::withMessages(['seats' => trans_choice('transport.seats_taken', $taken)]);
            }
            if ($trip->driver_id !== null && $trip->passengers()->where('participant_id', $trip->driver_id)->exists()) {
                throw ValidationException::withMessages(['driver_id' => __('transport.driver_is_passenger')]);
            }
            $trip->save();
        });
    }
}
