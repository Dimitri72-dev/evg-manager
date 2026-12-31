<?php

declare(strict_types=1);

namespace App\Modules\Event\Enums;

/**
 * Droits de modification accordes a un co-organisateur, module par module. La consultation est toujours permise.
 */
enum EventPermission: string
{
    /** Nom, dates, lieu et informations pratiques de l'evenement. */
    case Details = 'details';

    /** Participants, liens prives et invitations. */
    case Participants = 'participants';

    /** Activites, planning et sondages. */
    case Program = 'program';

    /** Hebergement et transport. */
    case Logistics = 'logistics';

    /** Budget, cotisations, depenses et comptes. */
    case Finances = 'finances';
}
