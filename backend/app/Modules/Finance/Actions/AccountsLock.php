<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Event\Models\Event;
use Closure;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Serialise les ecritures comptables d'un evenement.
 */
final readonly class AccountsLock
{
    /**
     * Execute une ecriture en transaction, evenement verrouille.
     *
     * @template T
     *
     * @param  Closure(Event): T  $write  recoit l'evenement a jour
     * @return T
     */
    public function run(Event $event, Closure $write): mixed
    {
        return DB::transaction(fn () => $write(Event::whereKey($event->id)->lockForUpdate()->firstOrFail()));
    }

    /**
     * Idem, en refusant si les comptes sont clos.
     *
     * @template T
     *
     * @param  Closure(Event): T  $write
     * @return T
     *
     * @throws ConflictHttpException
     */
    public function whileOpen(Event $event, Closure $write): mixed
    {
        return $this->run($event, function (Event $locked) use ($write): mixed {
            if ($locked->accounts_closed_at !== null) {
                throw new ConflictHttpException(__('finance.closed'));
            }

            return $write($locked);
        });
    }
}
