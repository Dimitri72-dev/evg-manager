<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Domain\ExpenseSplitter;
use App\Modules\Finance\Enums\SplitMode;
use App\Modules\Finance\Models\Expense;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;

/**
 * Charge les comptes d'un evenement et determine les parts en vigueur.
 */
final readonly class LoadLedger
{
    public function __construct(private ExpenseSplitter $splitter) {}

    /**
     * Les depenses entre tous sont reparties a la volee, sauf si la cloture les a figees.
     */
    public function handle(Event $event): Ledger
    {
        $participants = $event->participants()->orderBy('display_name')->orderBy('id')->get();
        $expenses = $event->expenses()->with('shares')->orderByDesc('spent_on')->orderByDesc('created_at')->orderBy('id')->get();
        $everyone = array_values($participants
            ->filter(fn (Participant $participant): bool => $participant->status === ParticipantStatus::Confirmed && ! $participant->is_honoree)
            ->map(fn (Participant $participant): string => $participant->id)
            ->all());
        $shares = [];

        foreach ($expenses as $expense) {
            $shares[$expense->id] = $expense->split_mode === SplitMode::All && $event->accounts_closed_at === null
                ? $this->splitAmong($expense, $everyone)
                : $expense->shares->pluck('amount_cents', 'participant_id')->all();
        }

        return new Ledger(
            $participants,
            $expenses,
            $event->transfers()->orderByDesc('paid_on')->orderByDesc('created_at')->orderBy('id')->get(),
            $shares,
        );
    }

    /**
     * Repartit entre tous ; sans aucun confirme, la depense reste a la charge de son payeur.
     *
     * @param  list<string>  $participantIds
     * @return array<string, int>
     */
    private function splitAmong(Expense $expense, array $participantIds): array
    {
        return $this->splitter->equally($expense->amount_cents, $participantIds ?: [$expense->paid_by_id], $expense->id);
    }
}
