<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Actions;

use App\Modules\Accommodation\Models\Accommodation;
use Illuminate\Validation\ValidationException;

/**
 * Remplace la fiche d'un logement.
 */
final readonly class UpdateAccommodation
{
    public function __construct(private AccommodationLock $lock) {}

    /**
     * Enregistre la fiche, si les chambres existantes tiennent dans le nombre de couchages.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function handle(Accommodation $accommodation, array $data): void
    {
        $this->lock->run($accommodation, function (Accommodation $accommodation) use ($data): void {
            $accommodation->fill($data);
            $beds = (int) $accommodation->rooms()->sum('beds');
            if ($accommodation->capacity !== null && $beds > $accommodation->capacity) {
                throw ValidationException::withMessages(['capacity' => __('accommodation.capacity_below_rooms', ['beds' => $beds])]);
            }
            $accommodation->save();
        });
    }
}
