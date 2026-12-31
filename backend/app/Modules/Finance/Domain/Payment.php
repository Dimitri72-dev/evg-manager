<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

/**
 * Somme versee d'un participant a un autre : cotisation ou remboursement.
 */
final readonly class Payment
{
    /**
     * @param  int  $amount  montant en centimes
     */
    public function __construct(
        public string $fromId,
        public string $toId,
        public int $amount,
    ) {}
}
