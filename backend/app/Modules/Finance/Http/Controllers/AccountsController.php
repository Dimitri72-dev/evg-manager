<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\AccountsLock;
use App\Modules\Finance\Actions\CloseAccounts;
use App\Modules\Finance\Domain\Payment;
use App\Modules\Finance\Domain\SettlementCalculator;
use App\Modules\Finance\Http\Requests\TreasurerRequest;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Finance\Queries\ContributionSummary;
use App\Modules\Finance\Queries\LoadLedger;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Comptes d'un evenement : soldes, remboursements proposes, tresorier et cloture.
 */
final class AccountsController
{
    /**
     * Soldes de chacun et remboursements qui les ramenent a zero.
     */
    public function show(Event $event, LoadLedger $loadLedger, SettlementCalculator $calculator): JsonResponse
    {
        $ledger = $loadLedger->handle($event);
        $balances = $ledger->balances();
        $settlement = $calculator->handle($balances);

        return response()->json(['data' => [
            'closed_at' => $event->accounts_closed_at?->toIso8601ZuluString(),
            'treasurer_id' => $event->treasurer_id,
            'spent_cents' => (int) $ledger->expenses->sum('amount_cents'),
            'participants' => $ledger->participants->map(fn (Participant $participant): array => [
                'id' => $participant->id,
                'display_name' => $participant->display_name,
                'status' => $participant->status,
                'is_honoree' => $participant->is_honoree,
                ...$ledger->totalsOf($participant->id),
                'balance_cents' => $balances[$participant->id],
            ])->values(),
            'payments' => array_map(fn (Payment $payment): array => [
                'from_participant_id' => $payment->fromId,
                'to_participant_id' => $payment->toId,
                'amount_cents' => $payment->amount,
            ], $settlement->payments),
            'is_optimal' => $settlement->isOptimal,
            'transfers' => $ledger->transfers->map(fn (Transfer $transfer): array => [
                'id' => $transfer->id,
                'from_participant_id' => $transfer->from_participant_id,
                'to_participant_id' => $transfer->to_participant_id,
                'amount_cents' => $transfer->amount_cents,
                'kind' => $transfer->kind,
                'paid_on' => $transfer->paid_on->toDateString(),
                'note' => $transfer->note,
            ])->values(),
        ]]);
    }

    /**
     * Comptes du participant identifie par son lien, et de lui seul.
     *
     * Les personnes a rembourser n'apparaissent qu'apres la cloture, quand les montants sont definitifs.
     * Le futur marie ne recoit aucun libelle : il pourrait trahir une surprise.
     */
    public function guest(Request $request, LoadLedger $loadLedger, SettlementCalculator $calculator, ContributionSummary $contributions): JsonResponse
    {
        $guest = AuthenticateGuest::participant($request);
        $event = $guest->event;
        $ledger = $loadLedger->handle($event);
        $balances = $ledger->balances();
        $isClosed = $event->accounts_closed_at !== null;
        $payments = array_filter(
            $isClosed ? $calculator->handle($balances)->payments : [],
            fn (Payment $payment): bool => in_array($guest->id, [$payment->fromId, $payment->toId], true),
        );
        $names = $ledger->participants->pluck('display_name', 'id');
        $contribution = array_column($contributions->handle($event)['participants'], null, 'id')[$guest->id];

        return response()->json(['data' => [
            'currency' => $event->currency,
            'is_closed' => $isClosed,
            ...$ledger->totalsOf($guest->id),
            'balance_cents' => $balances[$guest->id],
            'contribution' => [
                'due_cents' => $contribution['due_cents'],
                'paid_cents' => $contribution['paid_cents'],
                'remaining_cents' => $contribution['remaining_cents'],
                // A qui verser, seulement s'il reste quelque chose a verser.
                'treasurer' => $contribution['remaining_cents'] > 0 && ! $isClosed ? $names[$event->treasurer_id ?? ''] ?? null : null,
            ],
            'expenses' => $guest->is_honoree ? [] : $ledger->expenses
                ->filter(fn (Expense $expense): bool => isset($ledger->shares[$expense->id][$guest->id]))
                ->map(fn (Expense $expense): array => [
                    'label' => $expense->label,
                    'spent_on' => $expense->spent_on->toDateString(),
                    'share_cents' => $ledger->shares[$expense->id][$guest->id],
                ])->values(),
            'payments' => array_map(fn (Payment $payment): array => [
                'direction' => $payment->fromId === $guest->id ? 'send' : 'receive',
                'name' => $names[$payment->fromId === $guest->id ? $payment->toId : $payment->fromId],
                'amount_cents' => $payment->amount,
            ], array_values($payments)),
        ]]);
    }

    /**
     * Designe le tresorier.
     */
    public function treasurer(TreasurerRequest $request, Event $event, AccountsLock $lock): Response
    {
        $lock->run($event, fn (Event $event): bool => $event->update(['treasurer_id' => $request->validated('participant_id')]));

        return response()->noContent();
    }

    /**
     * Clot les comptes.
     */
    public function close(Event $event, #[CurrentUser] User $user, CloseAccounts $accounts): Response
    {
        $accounts->close($event, $user);

        return response()->noContent();
    }

    /**
     * Rouvre les comptes.
     */
    public function reopen(Event $event, #[CurrentUser] User $user, CloseAccounts $accounts): Response
    {
        $accounts->reopen($event, $user);

        return response()->noContent();
    }
}
