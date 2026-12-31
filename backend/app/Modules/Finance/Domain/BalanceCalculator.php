<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

/**
 * Calcule le solde de chacun. Positif : on lui doit de l'argent ; negatif : il en doit.
 */
final readonly class BalanceCalculator
{
    /**
     * Solde = depenses payees + versements envoyes - versements recus - parts dues.
     *
     * @param  iterable<SharedExpense>  $expenses
     * @param  iterable<Payment>  $payments
     * @return array<string, int> solde en centimes de chaque personne concernee ; leur somme est nulle
     */
    public function handle(iterable $expenses, iterable $payments): array
    {
        $balances = [];

        foreach ($expenses as $expense) {
            $balances[$expense->paidById] = ($balances[$expense->paidById] ?? 0) + $expense->amount();
            foreach ($expense->shares as $id => $share) {
                $balances[$id] = ($balances[$id] ?? 0) - $share;
            }
        }
        foreach ($payments as $payment) {
            $balances[$payment->fromId] = ($balances[$payment->fromId] ?? 0) + $payment->amount;
            $balances[$payment->toId] = ($balances[$payment->toId] ?? 0) - $payment->amount;
        }

        return $balances;
    }
}
