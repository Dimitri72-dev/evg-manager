<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Resources;

use App\Modules\Participant\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Participant, tel que presente aux organisateurs.
 *
 * @mixin Participant
 */
final class ParticipantResource extends JsonResource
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
            'display_name' => $this->display_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'responded_at' => $this->responded_at?->toIso8601ZuluString(),
            'is_honoree' => $this->is_honoree,
            'is_organizer' => $this->resource->isOrganizer(),
            'can_be_invited' => $this->resource->canBeInvitedByEmail(),
            'invitation_status' => $this->invitation_status,
            'invitation_sent_at' => $this->invitation_sent_at?->toIso8601ZuluString(),
            'guest_notes' => $this->guest_notes,
            'internal_notes' => $this->internal_notes,
        ];
    }
}
