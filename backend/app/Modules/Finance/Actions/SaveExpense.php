<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Domain\ExpenseSplitter;
use App\Modules\Finance\Domain\InvalidSplit;
use App\Modules\Finance\Enums\SplitMode;
use App\Modules\Finance\Models\Expense;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Ajoute ou remplace une depense et ses parts.
 */
final readonly class SaveExpense
{
    private const MAX_PER_EVENT = 500;

    public function __construct(
        private AccountsLock $lock,
        private ExpenseSplitter $splitter,
        private AuditLogger $audit,
    ) {}

    /**
     * Enregistre la depense.
     *
     * @param  array<string, mixed>  $data  champs de la depense
     * @param  list<string>  $participantIds  concernes, pour le mode "selected"
     * @param  array<string, int>  $customShares  parts saisies, pour le mode "custom"
     *
     * @throws ConflictHttpException comptes clos ou trop de depenses
     */
    public function handle(Event $event, Expense $expense, array $data, array $participantIds, array $customShares, User $author): Expense
    {
        return $this->lock->whileOpen($event, function (Event $event) use ($expense, $data, $participantIds, $customShares, $author): Expense {
            $isNew = ! $expense->exists;

            if ($isNew) {
                if ($event->expenses()->count() >= self::MAX_PER_EVENT) {
                    throw new ConflictHttpException(__('finance.too_many'));
                }
                $expense->id = $expense->newUniqueId();
                $expense->event_id = $event->id;
                $expense->created_by_user_id = $author->id;
            }
            $expense->fill($data);
            $shares = $this->shares($expense, $participantIds, $customShares);
            $expense->save();
            $expense->replaceShares($shares);

            $this->audit->record(
                $isNew ? AuditAction::ExpenseCreated : AuditAction::ExpenseUpdated,
                $author,
                $expense,
                ['amount_cents' => $expense->amount_cents],
                $event->id,
            );

            return $expense;
        });
    }

    /**
     * Parts a enregistrer ; aucune pour une depense entre tous, repartie a la lecture.
     *
     * @param  list<string>  $participantIds
     * @param  array<string, int>  $customShares
     * @return array<string, int>
     *
     * @throws ValidationException repartition incoherente
     */
    private function shares(Expense $expense, array $participantIds, array $customShares): array
    {
        try {
            return match ($expense->split_mode) {
                SplitMode::All => [],
                SplitMode::Selected => $this->splitter->equally($expense->amount_cents, $participantIds, $expense->id),
                SplitMode::Custom => $this->splitter->custom($expense->amount_cents, $customShares),
            };
        } catch (InvalidSplit $exception) {
            $field = $expense->split_mode === SplitMode::Custom ? 'shares' : 'participant_ids';

            throw ValidationException::withMessages([$field => __("finance.split.$exception->reason")]);
        }
    }
}
