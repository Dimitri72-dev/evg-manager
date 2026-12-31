<?php

declare(strict_types=1);

namespace App\Modules\Task\Enums;

/**
 * Proximite de l'echeance d'une tache non terminee.
 */
enum TaskUrgency: string
{
    /** L'echeance est passee. */
    case Overdue = 'overdue';

    /** L'echeance tombe dans les sept jours. */
    case Soon = 'soon';
}
