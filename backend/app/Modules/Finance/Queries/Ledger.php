<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Finance\Domain\BalanceCalculator;
use App\Modules\Finance\Domain\Payment;
use App\Modules\Finance\Domain\SharedExpense;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Participant\Models\Participant;
use Illuminate\Database\Eloquent\Collection;

/**
 * Comptes d'un evenement a un instant donne.
 */
final readonly class Ledger
{
    /**
     * @param  Collection<int, Participant>  $participants
     * @param  Collection<int, Expense>  $expenses
     * @param  Collection<int, Transfer>  $transfers
     * @param  array<string, array<string, int>>  $shares  parts en vigueur, par depense puis par participant
     */
    public function __construct(
        public Collection $participants,
        public Collection $expenses,
        public Collection $transfers,
        public array $shares,
    ) {}

    /**
     * Soldes de tous les participants, y compris nuls.
     *
     * @return array<string, int>
     */
    public function balances(): array
    {
        $expenses = $this->expenses->map(fn (Expense $expense) => new SharedExpense($expense->paid_by_id, $this->shares[$expense->id]));
        $payments = $this->transfers->map(fn (Transfer $transfer) => new Payment(
            $transfer->from_participant_id,
            $transfer->to_participant_id,
            $transfer->amount_cents,
        ));

        return [
            ...$this->participants->mapWithKeys(fn (Participant $participant): array => [$participant->id => 0])->all(),
            ...(new BalanceCalculator)->handle($expenses, $payments),
        ];
    }

    /**
     * Detail du solde d'un participant, en centimes.
     *
     * @return array{paid_cents: int, share_cents: int, sent_cents: int, received_cents: int}
     */
    public function totalsOf(string $participantId): array
    {
        return [
            'paid_cents' => (int) $this->expenses->where('paid_by_id', $participantId)->sum('amount_cents'),
            'share_cents' => (int) array_sum(array_column($this->shares, $participantId)),
            'sent_cents' => (int) $this->transfers->where('from_participant_id', $participantId)->sum('amount_cents'),
            'received_cents' => (int) $this->transfers->where('to_participant_id', $participantId)->sum('amount_cents'),
        ];
    }
}
