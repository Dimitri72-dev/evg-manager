<?php

declare(strict_types=1);

namespace App\Modules\Participant\Queries;

use App\Modules\Participant\Models\AccessToken;

/**
 * Retrouve un acces valide a partir du jeton d'un participant.
 */
final readonly class FindGuestAccess
{
    /**
     * Renvoie l'acces, ou null si le jeton est inconnu, revoque ou expire.
     */
    public function handle(string $secret): ?AccessToken
    {
        $access = AccessToken::usable()->with('participant.event')->firstWhere('token_hash', AccessToken::hash($secret));

        // Une precision d'une heure suffit et evite une ecriture par requete.
        if ($access !== null && ($access->last_used_at === null || $access->last_used_at->lessThan(now()->subHour()))) {
            $access->update(['last_used_at' => now()]);
        }

        return $access;
    }
}
