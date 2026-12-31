<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Queries\FindGuestAccess;
use Illuminate\Auth\AuthenticationException;

/**
 * Ouvre l'espace d'un participant a partir de son lien prive.
 */
final readonly class OpenGuestAccess
{
    public function __construct(private FindGuestAccess $findAccess) {}

    /**
     * Verifie le jeton et note que le participant a vu son invitation.
     *
     * @throws AuthenticationException lien inconnu, revoque ou expire, sans distinction
     */
    public function handle(string $secret): AccessToken
    {
        $access = $this->findAccess->handle($secret)
            ?? throw new AuthenticationException(__('participant.invalid_link'));

        if ($access->participant->status === ParticipantStatus::Invited) {
            $access->participant->update(['status' => ParticipantStatus::Pending]);
        }

        return $access;
    }
}
