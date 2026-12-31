<?php

declare(strict_types=1);

namespace App\Modules\Activity\Enums;

/**
 * Avancement de la reservation d'une activite.
 */
enum BookingStatus: string
{
    case Idea = 'idea';
    case ToBook = 'to_book';
    case Booked = 'booked';
    /** Annulee : ses etapes disparaissent du programme des participants. */
    case Cancelled = 'cancelled';
}
