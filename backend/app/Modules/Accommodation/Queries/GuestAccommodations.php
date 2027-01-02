<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Queries;

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Accommodation\Models\Room;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Builder;

/**
 * Logements qu'un participant a le droit de voir.
 */
final readonly class GuestAccommodations
{
    /**
     * Logements visibles. Un logement cache n'existe pas pour lui.
     *
     * @return Builder<Accommodation>
     */
    public function query(Participant $participant): Builder
    {
        return Accommodation::where('event_id', $participant->event_id)->whereIn('visibility', Visibility::visibleTo($participant->is_honoree));
    }

    /**
     * Liste blanche : ni prix, ni reservation, ni proprietaire, ni autres occupants.
     *
     * @return list<array<string, mixed>>
     */
    public function handle(Participant $participant): array
    {
        $isConfirmed = $participant->status === ParticipantStatus::Confirmed;

        return array_values($this->query($participant)
            ->with('rooms.assignments')
            ->orderBy('check_in_at')->orderBy('id')->get()
            ->map(fn (Accommodation $accommodation): array => [
                'id' => $accommodation->id,
                'name' => $accommodation->name,
                'address' => $accommodation->address,
                'description' => $accommodation->description,
                'check_in_at' => $accommodation->check_in_at?->toIso8601ZuluString(),
                'check_out_at' => $accommodation->check_out_at?->toIso8601ZuluString(),
                // Codes et cles : seulement pour qui vient.
                'access_info' => $isConfirmed ? $accommodation->access_info : null,
                'room' => $accommodation->rooms->first(
                    fn (Room $room): bool => $room->assignments->contains('participant_id', $participant->id),
                )?->name,
            ])->all());
    }
}
