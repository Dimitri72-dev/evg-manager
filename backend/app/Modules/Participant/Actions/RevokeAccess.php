<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;

/**
 * Revoque des liens prives, avec effet des la requete suivante.
 */
final readonly class RevokeAccess
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Revoque un lien.
     */
    public function one(AccessToken $token, ?User $author = null): void
    {
        if ($token->revoked_at === null) {
            $token->update(['revoked_at' => now()]);
            $this->audit->record(AuditAction::AccessLinkRevoked, $author, $token, ['participant_id' => $token->participant_id], $token->event_id);
        }
    }

    /**
     * Revoque tous les liens d'un participant.
     */
    public function all(Participant $participant): void
    {
        $participant->accessTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }
}
