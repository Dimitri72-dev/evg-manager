<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

/**
 * Raison d'un versement entre deux participants.
 */
enum TransferKind: string
{
    case Contribution = 'contribution';
    case Reimbursement = 'reimbursement';
}
