<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

/**
 * Depense payee par une personne et repartie entre plusieurs.
 */
final readonly class SharedExpense
{
    /**
     * Le montant n'est pas fourni : c'est la somme des parts, ce qui garantit des soldes de somme nulle.
     *
     * @param  array<string, int>  $shares  part de chaque participant, en centimes
     */
    public function __construct(
        public string $paidById,
        public array $shares,
    ) {}

    /**
     * Montant total, en centimes.
     */
    public function amount(): int
    {
        return (int) array_sum($this->shares);
    }
}
