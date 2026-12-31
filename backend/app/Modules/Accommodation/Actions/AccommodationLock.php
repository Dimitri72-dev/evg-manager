<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Actions;

use App\Modules\Accommodation\Models\Accommodation;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Serialise les ecritures d'un logement : sans verrou, deux saisies simultanees depasseraient les couchages.
 */
final readonly class AccommodationLock
{
    /**
     * Execute une ecriture en transaction, logement verrouille.
     *
     * @template T
     *
     * @param  Closure(Accommodation): T  $write  recoit le logement a jour
     * @return T
     */
    public function run(Accommodation $accommodation, Closure $write): mixed
    {
        return DB::transaction(fn () => $write(Accommodation::whereKey($accommodation->id)->lockForUpdate()->firstOrFail()));
    }
}
