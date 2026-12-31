<?php

declare(strict_types=1);

namespace App\Modules\Finance;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseShare;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Participant\Models\Participant;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Lien entre les finances et le module Participant.
 */
class FinanceServiceProvider extends ServiceProvider
{
    /**
     * Refuse de supprimer un participant present dans les comptes : les soldes des autres changeraient.
     */
    public function boot(): void
    {
        Participant::deleting(function (Participant $participant): void {
            $id = $participant->id;

            if (Expense::where('paid_by_id', $id)->exists()
                || ExpenseShare::where('participant_id', $id)->exists()
                || Transfer::where('from_participant_id', $id)->orWhere('to_participant_id', $id)->exists()
                || Event::where('treasurer_id', $id)->exists()) {
                throw new ConflictHttpException(__('finance.participant_in_accounts'));
            }
        });
    }
}
