<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Resources;

use App\Modules\Participant\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Espace d'un participant : sa fiche et ce qu'il peut savoir de l'evenement.
 *
 * Liste blanche : les notes internes et les autres participants n'y figurent jamais.
 *
 * @mixin Participant
 */
final class GuestResource extends JsonResource
{
    /**
     * Champs exposes.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $event = $this->event;

        return [
            'participant' => [
                'display_name' => $this->display_name,
                'email' => $this->email,
                'phone' => $this->phone,
                'status' => $this->status,
                'guest_notes' => $this->guest_notes,
                // Le futur marie ne recoit jamais de rappel.
                ...$this->is_honoree ? [] : ['accepts_reminders' => $this->accepts_reminders],
            ],
            'event' => [
                'name' => $event->name,
                'starts_at' => $event->starts_at?->toIso8601ZuluString(),
                'ends_at' => $event->ends_at?->toIso8601ZuluString(),
                'timezone' => $event->timezone,
                // Le lieu et les textes libres peuvent trahir une surprise : absents pour le futur marie.
                ...$this->is_honoree ? [] : [
                    'location' => $event->location,
                    'description' => $event->description,
                    'practical_info' => $event->practical_info,
                ],
            ],
        ];
    }
}
