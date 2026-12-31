<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

/**
 * Remboursements qui ramenent tous les soldes a zero.
 */
final readonly class Settlement
{
    /**
     * @param  list<Payment>  $payments
     * @param  bool  $isOptimal  vrai si aucun autre calcul ne donnerait moins de versements
     */
    public function __construct(
        public array $payments,
        public bool $isOptimal,
    ) {}
}
