<?php

declare(strict_types=1);

namespace App\Modules\Transport\Actions;

use App\Modules\Transport\Models\Trip;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Serialise les ecritures d'un trajet : sans verrou, deux inscriptions simultanees prendraient la derniere place.
 */
final readonly class TripLock
{
    /**
     * Execute une ecriture en transaction, trajet verrouille.
     *
     * @template T
     *
     * @param  Closure(Trip): T  $write  recoit le trajet a jour
     * @return T
     */
    public function run(Trip $trip, Closure $write): mixed
    {
        return DB::transaction(fn () => $write(Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail()));
    }
}
