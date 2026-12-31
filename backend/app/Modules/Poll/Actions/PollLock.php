<?php

declare(strict_types=1);

namespace App\Modules\Poll\Actions;

use App\Modules\Poll\Models\Poll;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Serialise les ecritures d'un sondage : vote, modification, cloture et depouillement.
 */
final readonly class PollLock
{
    /**
     * Execute une ecriture en transaction, sondage verrouille.
     *
     * @template T
     *
     * @param  Closure(Poll): T  $write  recoit le sondage a jour
     * @return T
     */
    public function run(Poll $poll, Closure $write): mixed
    {
        return DB::transaction(fn () => $write(Poll::whereKey($poll->id)->lockForUpdate()->firstOrFail()));
    }
}
