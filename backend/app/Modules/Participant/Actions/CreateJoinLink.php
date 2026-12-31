<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\JoinLink;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Cree un lien de groupe. Son adresse n'est disponible qu'a cet instant.
 */
final readonly class CreateJoinLink
{
    private const MAX_ACTIVE = 5;

    public function __construct(private AuditLogger $audit) {}

    /**
     * Enregistre l'empreinte du jeton et renvoie l'adresse a partager.
     *
     * @return array{link: JoinLink, url: string}
     */
    public function handle(Event $event, User $author): array
    {
        if ($event->joinLinks()->usable()->count() >= self::MAX_ACTIVE) {
            throw new ConflictHttpException(__('participant.join.too_many_links'));
        }

        $secret = bin2hex(random_bytes(32));
        $link = $event->joinLinks()->create([
            'token_hash' => AccessToken::hash($secret),
            'expires_at' => now()->addDays(config()->integer('evg.join_link_days')),
        ]);
        $this->audit->record(AuditAction::JoinLinkCreated, $author, $link, eventId: $event->id);

        // Apres le #, le jeton n'est transmis ni aux journaux ni au Referer.
        return ['link' => $link->refresh(), 'url' => config()->string('app.url').'/rejoindre#'.$secret];
    }
}
