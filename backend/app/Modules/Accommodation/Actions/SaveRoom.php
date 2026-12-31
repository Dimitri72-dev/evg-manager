<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Actions;

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Accommodation\Models\Room;
use App\Modules\Accommodation\Models\RoomAssignment;
use App\Modules\Participant\Models\Participant;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Ajoute ou remplace une chambre et ses occupants.
 */
final readonly class SaveRoom
{
    private const MAX_PER_ACCOMMODATION = 50;

    public function __construct(private AccommodationLock $lock) {}

    /**
     * Enregistre la chambre sans jamais depasser ses couchages ni ceux du logement.
     *
     * @param  string|null  $roomId  null pour une nouvelle chambre
     * @param  list<string>  $participantIds  tous les occupants
     *
     * @throws ValidationException
     */
    public function handle(Accommodation $accommodation, ?string $roomId, string $name, int $beds, array $participantIds): Room
    {
        return $this->lock->run($accommodation, function (Accommodation $accommodation) use ($roomId, $name, $beds, $participantIds): Room {
            $rooms = $accommodation->rooms()->get();
            if ($roomId === null && $rooms->count() >= self::MAX_PER_ACCOMMODATION) {
                throw new ConflictHttpException(__('accommodation.too_many_rooms'));
            }
            $this->checkBeds($accommodation, (int) $rooms->where('id', '!==', $roomId)->sum('beds'), $beds);
            $this->checkOccupants($accommodation, $roomId, $beds, $participantIds);

            $room = $roomId === null ? $accommodation->rooms()->make() : $accommodation->rooms()->findOrFail($roomId);
            $room->fill(['name' => $name, 'beds' => $beds])->save();
            $room->assignments()->delete();
            $room->assignments()->createMany(array_map(fn (string $id): array => [
                'event_id' => $accommodation->event_id,
                'accommodation_id' => $accommodation->id,
                'participant_id' => $id,
            ], $participantIds));

            return $room;
        });
    }

    /**
     * Refuse plus de couchages que n'en a le logement.
     *
     * @throws ValidationException
     */
    private function checkBeds(Accommodation $accommodation, int $otherBeds, int $beds): void
    {
        if ($accommodation->capacity !== null && $otherBeds + $beds > $accommodation->capacity) {
            throw ValidationException::withMessages(['beds' => __('accommodation.beds_above_capacity', [
                'capacity' => $accommodation->capacity, 'left' => max(0, $accommodation->capacity - $otherBeds),
            ])]);
        }
    }

    /**
     * Refuse trop d'occupants, un inconnu, ou quelqu'un qui dort deja dans une autre chambre du logement.
     *
     * @param  list<string>  $participantIds
     *
     * @throws ValidationException
     */
    private function checkOccupants(Accommodation $accommodation, ?string $roomId, int $beds, array $participantIds): void
    {
        $elsewhere = RoomAssignment::where('accommodation_id', $accommodation->id)->whereIn('participant_id', $participantIds)
            ->when($roomId !== null, fn ($query) => $query->where('room_id', '!=', $roomId));
        $known = Participant::where('event_id', $accommodation->event_id)->whereKey($participantIds)->count();

        $error = match (true) {
            count($participantIds) > $beds => trans_choice('accommodation.room_full', $beds),
            $known !== count($participantIds) => __('validation.in'),
            $elsewhere->exists() => __('accommodation.already_housed'),
            default => null,
        };
        if ($error !== null) {
            throw ValidationException::withMessages(['participant_ids' => $error]);
        }
    }
}
