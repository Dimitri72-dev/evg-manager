<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

/**
 * Repartit une depense entre des participants, en centimes entiers.
 */
final readonly class ExpenseSplitter
{
    /**
     * Repartit a parts egales ; les parts different d'un centime au plus.
     *
     * Les centimes restants suivent un ordre propre a chaque depense, donc stable d'un calcul a l'autre,
     * mais qui ne penalise pas toujours la meme personne.
     *
     * @param  int  $amount  montant en centimes
     * @param  list<string>  $participantIds
     * @param  string  $expenseId  determine l'ordre d'attribution des centimes restants
     * @return array<string, int> part de chaque participant
     *
     * @throws InvalidSplit
     */
    public function equally(int $amount, array $participantIds, string $expenseId): array
    {
        $this->ensurePositive($amount);

        if ($participantIds === []) {
            throw new InvalidSplit(InvalidSplit::NO_PARTICIPANT);
        }
        if (count(array_unique($participantIds)) !== count($participantIds)) {
            throw new InvalidSplit(InvalidSplit::DUPLICATE);
        }

        usort($participantIds, fn (string $a, string $b): int => hash('sha256', $expenseId.$a) <=> hash('sha256', $expenseId.$b));
        $count = count($participantIds);
        $base = intdiv($amount, $count);
        $remainder = $amount % $count;
        $shares = [];

        foreach ($participantIds as $index => $id) {
            $shares[$id] = $base + ($index < $remainder ? 1 : 0);
        }

        return $shares;
    }

    /**
     * Controle des parts saisies une a une.
     *
     * @param  int  $amount  montant en centimes
     * @param  array<string, int>  $shares  part de chaque participant
     * @return array<string, int> parts non nulles
     *
     * @throws InvalidSplit
     */
    public function custom(int $amount, array $shares): array
    {
        $this->ensurePositive($amount);

        foreach ($shares as $share) {
            if ($share < 0) {
                throw new InvalidSplit(InvalidSplit::INVALID_AMOUNT);
            }
        }
        if (array_sum($shares) !== $amount) {
            throw new InvalidSplit(InvalidSplit::TOTAL_MISMATCH);
        }

        return array_filter($shares);
    }

    /**
     * Refuse une depense nulle ou negative.
     */
    private function ensurePositive(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidSplit(InvalidSplit::INVALID_AMOUNT);
        }
    }
}
