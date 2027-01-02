<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Http\Resources;

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Accommodation\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Logement et chambres, tels que presentes aux organisateurs.
 *
 * @mixin Accommodation
 */
final class AccommodationResource extends JsonResource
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
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            'check_in_at' => $this->check_in_at?->toIso8601ZuluString(),
            'check_out_at' => $this->check_out_at?->toIso8601ZuluString(),
            'capacity' => $this->capacity,
            'owner_contact' => $this->owner_contact,
            'booking_notes' => $this->booking_notes,
            'access_info' => $this->access_info,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'visibility' => $this->visibility,
            'rooms' => $this->rooms->map(fn (Room $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'beds' => $room->beds,
                'participant_ids' => $room->assignments->pluck('participant_id')->all(),
            ])->all(),
        ];
    }
}
