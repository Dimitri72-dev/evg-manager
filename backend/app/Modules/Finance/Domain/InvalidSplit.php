<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain;

use DomainException;

/**
 * Repartition impossible d'une depense. Le motif permet d'afficher un message clair.
 */
final class InvalidSplit extends DomainException
{
    public const NO_PARTICIPANT = 'no_participant';

    public const DUPLICATE = 'duplicate';

    public const INVALID_AMOUNT = 'invalid_amount';

    public const TOTAL_MISMATCH = 'total_mismatch';

    public function __construct(public readonly string $reason)
    {
        parent::__construct("Repartition invalide : $reason.");
    }
}
