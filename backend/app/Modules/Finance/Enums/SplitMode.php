<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

/**
 * Repartition d'une depense.
 */
enum SplitMode: string
{
    /** Entre les confirmes, hors futur marie : suit la liste jusqu'a la cloture des comptes. */
    case All = 'all';
    case Selected = 'selected';
    case Custom = 'custom';
}
