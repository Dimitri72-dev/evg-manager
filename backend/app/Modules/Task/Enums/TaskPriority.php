<?php

declare(strict_types=1);

namespace App\Modules\Task\Enums;

/**
 * Priorite d'une tache.
 */
enum TaskPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
}
