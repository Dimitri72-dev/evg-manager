<?php

declare(strict_types=1);

namespace App\Modules\Activity\Http\Resources;

use App\Modules\Activity\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Activite, telle que presentee aux organisateurs.
 *
 * @mixin Activity
 */
final class ActivityResource extends JsonResource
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
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,
            'address' => $this->address,
            'price_per_person_cents' => $this->price_per_person_cents,
            'price_total_cents' => $this->price_total_cents,
            'min_participants' => $this->min_participants,
            'max_participants' => $this->max_participants,
            'contact' => $this->contact,
            'website' => $this->website,
            'booking_status' => $this->booking_status,
            'booking_notes' => $this->booking_notes,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'visibility' => $this->visibility,
        ];
    }
}
