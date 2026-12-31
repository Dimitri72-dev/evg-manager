<?php

declare(strict_types=1);

namespace App\Modules\Participant\Enums;

/**
 * Reponse d'un participant a l'invitation.
 */
enum ParticipantStatus: string
{
    /** N'a pas encore ouvert son lien. */
    case Invited = 'invited';

    /** A ouvert son lien sans trancher. */
    case Pending = 'pending';

    case Confirmed = 'confirmed';

    case Declined = 'declined';

    /**
     * Indique si le participant a tranche.
     */
    public function isAnswer(): bool
    {
        return $this === self::Confirmed || $this === self::Declined;
    }
}
