<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\AccountsLock;
use App\Modules\Finance\Actions\SaveExpense;
use App\Modules\Finance\Http\Requests\ExpenseRequest;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Queries\LoadLedger;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Depenses d'un evenement, cote organisateurs.
 */
final class ExpenseController
{
    /**
     * Liste les depenses avec leurs parts en vigueur, les plus recentes d'abord.
     */
    public function index(Event $event, LoadLedger $loadLedger): JsonResponse
    {
        $ledger = $loadLedger->handle($event);

        return response()->json(['data' => $ledger->expenses->map(fn (Expense $expense): array => [
            'id' => $expense->id,
            'label' => $expense->label,
            'category' => $expense->category,
            'amount_cents' => $expense->amount_cents,
            'spent_on' => $expense->spent_on->toDateString(),
            'paid_by_id' => $expense->paid_by_id,
            'description' => $expense->description,
            'receipt' => $expense->receiptType(),
            'split_mode' => $expense->split_mode,
            'shares' => array_map(
                fn (string $id, int $amount): array => ['participant_id' => $id, 'amount_cents' => $amount],
                array_keys($ledger->shares[$expense->id]),
                $ledger->shares[$expense->id],
            ),
        ])->values()]);
    }

    /**
     * Ajoute une depense.
     */
    public function store(ExpenseRequest $request, Event $event, #[CurrentUser] User $user, SaveExpense $save): JsonResponse
    {
        $expense = $save->handle($event, new Expense, $request->expenseData(), $request->participantIds(), $request->customShares(), $user);

        return response()->json(['data' => ['id' => $expense->id]], 201);
    }

    /**
     * Remplace une depense et sa repartition.
     */
    public function update(ExpenseRequest $request, Event $event, Expense $expense, #[CurrentUser] User $user, SaveExpense $save): Response
    {
        $save->handle($event, $expense, $request->expenseData(), $request->participantIds(), $request->customShares(), $user);

        return response()->noContent();
    }

    /**
     * Supprime une depense.
     */
    public function destroy(Event $event, Expense $expense, #[CurrentUser] User $user, AccountsLock $lock, AuditLogger $audit): Response
    {
        $lock->whileOpen($event, function () use ($event, $expense, $user, $audit): void {
            $expense->delete();
            $audit->record(AuditAction::ExpenseDeleted, $user, $expense, ['amount_cents' => $expense->amount_cents], $event->id);
        });
        $receipt = $expense->receiptPath();

        if ($receipt !== null) {
            Expense::receiptDisk()->delete($receipt);
        }

        return response()->noContent();
    }
}
