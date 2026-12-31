<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Enums\SplitMode;
use App\Modules\Finance\Models\ExpenseShare;
use App\Modules\Finance\Queries\LoadLedger;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;

/**
 * Clot ou rouvre les comptes. La cloture fige les depenses et toutes les parts ; les remboursements restent possibles.
 */
final readonly class CloseAccounts
{
    public function __construct(
        private AccountsLock $lock,
        private LoadLedger $loadLedger,
        private AuditLogger $audit,
    ) {}

    /**
     * Enregistre les parts des depenses entre tous, puis clot les comptes.
     */
    public function close(Event $event, User $author): void
    {
        $this->lock->whileOpen($event, function (Event $event) use ($author): void {
            $ledger = $this->loadLedger->handle($event);

            foreach ($ledger->expenses->where('split_mode', SplitMode::All) as $expense) {
                $expense->replaceShares($ledger->shares[$expense->id]);
            }
            $event->update(['accounts_closed_at' => now()]);
            $this->audit->record(AuditAction::AccountsClosed, $author, $event, eventId: $event->id);
        });
    }

    /**
     * Rouvre les comptes : les depenses entre tous suivent de nouveau la liste des confirmes.
     */
    public function reopen(Event $event, User $author): void
    {
        $this->lock->run($event, function (Event $event) use ($author): void {
            if ($event->accounts_closed_at === null) {
                return;
            }
            ExpenseShare::whereIn('expense_id', $event->expenses()->where('split_mode', SplitMode::All)->select('id'))->delete();
            $event->update(['accounts_closed_at' => null]);
            $this->audit->record(AuditAction::AccountsReopened, $author, $event, eventId: $event->id);
        });
    }
}
