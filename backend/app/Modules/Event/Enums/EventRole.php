<?php

declare(strict_types=1);

namespace App\Modules\Event\Enums;

/**
 * Role d'un utilisateur dans l'organisation d'un evenement.
 */
enum EventRole: string
{
    /** Organisateur principal, unique : tous les droits. */
    case Owner = 'owner';

    /** Co-organisateur : consultation, et permissions accordees module par module. */
    case CoOrganizer = 'co_organizer';
}
