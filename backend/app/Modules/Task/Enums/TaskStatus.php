<?php

declare(strict_types=1);

namespace App\Modules\Task\Enums;

/**
 * Avancement d'une tache.
 */
enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';
}
