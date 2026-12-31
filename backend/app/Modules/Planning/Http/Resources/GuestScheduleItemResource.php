<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Resources;

use App\Modules\Planning\Models\ScheduleItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Etape du planning, telle que presentee a un participant.
 *
 * Liste blanche : ni visibilite, ni contact, ni prix, ni informations de reservation.
 *
 * @mixin ScheduleItem
 */
final class GuestScheduleItemResource extends JsonResource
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
            'label' => $this->resource->label(),
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
            'travel_minutes' => $this->travel_minutes,
            'place' => $this->resource->place(),
            'notes' => $this->notes,
            'description' => $this->activity?->description,
            'website' => $this->activity?->website,
        ];
    }
}
