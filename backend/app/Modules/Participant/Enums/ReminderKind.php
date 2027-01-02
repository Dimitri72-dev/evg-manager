<?php

declare(strict_types=1);

namespace App\Modules\Participant\Enums;

/**
 * Raison d'un rappel par email.
 */
enum ReminderKind: string
{
    /** Le participant n'a pas encore repondu. */
    case Rsvp = 'rsvp';
    /** L'evenement approche, pour un participant confirme. */
    case Event = 'event';
}
