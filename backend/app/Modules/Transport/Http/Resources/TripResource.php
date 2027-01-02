<?php

declare(strict_types=1);

namespace App\Modules\Transport\Http\Resources;

use App\Modules\Transport\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Trajet, tel que presente aux organisateurs.
 *
 * @mixin Trip
 */
final class TripResource extends JsonResource
{
    /**
     * Champs exposes.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'driver_id' => $this->driver_id,
            'seats' => $this->seats,
            'departs_at' => $this->departs_at?->toIso8601ZuluString(),
            'departure_address' => $this->departure_address,
            'arrival_address' => $this->arrival_address,
            'meeting_point' => $this->meeting_point,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'visibility' => $this->visibility,
            'passenger_ids' => $this->passengers->pluck('participant_id')->all(),
        ];
    }
}
