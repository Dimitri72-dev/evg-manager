<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Resources;

use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Evenement, tel que presente a ses organisateurs.
 *
 * @mixin Event
 */
final class EventResource extends JsonResource
{
    /**
     * Champs exposes.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'location' => $this->location,
            'practical_info' => $this->practical_info,
            'starts_at' => $this->starts_at?->toIso8601ZuluString(),
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
            'timezone' => $this->timezone,
            'currency' => $this->currency,
            'reminders_enabled' => $this->reminders_enabled,
            'retained_until' => $this->retainedUntil()?->toIso8601ZuluString(),
            'role' => $this->resource->roleOf($user),
            'can' => [
                'update' => $user->can('update', $this->resource),
                'manage_participants' => $user->can('manageParticipants', $this->resource),
                'manage_program' => $user->can('manageProgram', $this->resource),
                'manage_logistics' => $user->can('manageLogistics', $this->resource),
                'manage_finances' => $user->can('manageFinances', $this->resource),
                'manage_members' => $user->can('manageMembers', $this->resource),
                'delete' => $user->can('delete', $this->resource),
            ],
        ];
    }
}
