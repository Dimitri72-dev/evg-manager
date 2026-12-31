<?php

declare(strict_types=1);

namespace App\Modules\Participant\Enums;

/**
 * Etat de la derniere invitation envoyee par email.
 */
enum InvitationStatus: string
{
    case Sending = 'sending';
    /** Acceptee par le serveur d'envoi, ce qui ne garantit pas la reception. */
    case Sent = 'sent';
    case Failed = 'failed';
}
