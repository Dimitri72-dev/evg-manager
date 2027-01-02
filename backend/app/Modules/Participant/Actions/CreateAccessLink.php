<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;

/**
 * Cree un lien prive. Son adresse n'est disponible qu'a cet instant.
 */
final readonly class CreateAccessLink
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Enregistre l'empreinte du jeton et renvoie l'adresse a transmettre.
     *
     * @param  User|null  $author  null pour un rappel automatique
     * @return array{token: AccessToken, url: string}
     */
    public function handle(Participant $participant, ?User $author = null): array
    {
        $secret = bin2hex(random_bytes(32));
        $token = $participant->accessTokens()->create([
            'event_id' => $participant->event_id,
            'token_hash' => AccessToken::hash($secret),
            'expires_at' => now()->addDays(config()->integer('evg.access_link_days')),
        ]);
        $this->audit->record(
            AuditAction::AccessLinkCreated,
            $author,
            $token,
            ['participant_id' => $participant->id, 'honoree' => $participant->is_honoree],
            $participant->event_id,
        );

        // Apres le #, le jeton n'est transmis ni aux journaux ni au Referer.
        return ['token' => $token->refresh(), 'url' => config()->string('app.url').'/i#'.$secret];
    }
}
