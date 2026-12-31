<?php

declare(strict_types=1);

namespace App\Modules\Availability\Enums;

/**
 * Disponibilite d'un participant a une date.
 */
enum Answer: string
{
    case Yes = 'yes';
    case Maybe = 'maybe';
    case No = 'no';
}
