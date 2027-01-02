<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Resources;

use App\Modules\Planning\Models\ScheduleItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Etape du planning, telle que presentee aux organisateurs.
 *
 * @mixin ScheduleItem
 */
final class ScheduleItemResource extends JsonResource
{
    /**
     * Champs exposes.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $activity = $this->activity;

        return [
            'id' => $this->id,
            'activity_id' => $this->activity_id,
            'booking_status' => $activity?->booking_status,
            'title' => $this->title,
            'label' => $this->resource->label(),
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
            'travel_minutes' => $this->travel_minutes,
            'address' => $this->address,
            'place' => $this->resource->place(),
            'notes' => $this->notes,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'visibility' => $this->visibility,
            // Une etape n'est jamais plus visible que son activite.
            'effective_visibility' => $this->visibility->restrictedBy($activity?->visibility),
        ];
    }
}
