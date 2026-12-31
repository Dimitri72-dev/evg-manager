<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Actions\CreateJoinLink;
use App\Modules\Participant\Models\JoinLink;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Liens de groupe, cote organisateurs.
 */
final class JoinLinkController
{
    /**
     * Liste les liens utilisables, sans leur adresse.
     */
    public function index(Event $event): JsonResponse
    {
        return response()->json(['data' => $event->joinLinks()->usable()->latest()->latest('id')->get()->map($this->present(...))]);
    }

    /**
     * Cree un lien ; "url" n'est renvoyee que cette fois.
     */
    public function store(Event $event, #[CurrentUser] User $user, CreateJoinLink $create): JsonResponse
    {
        ['link' => $link, 'url' => $url] = $create->handle($event, $user);

        return response()->json(['data' => $this->present($link), 'url' => $url], 201);
    }

    /**
     * Revoque un lien ; les demandes deja recues restent a traiter.
     */
    public function destroy(Event $event, JoinLink $joinLink, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $joinLink->update(['revoked_at' => now()]);
        $audit->record(AuditAction::JoinLinkRevoked, $user, $joinLink, eventId: $event->id);

        return response()->noContent();
    }

    /**
     * Champs exposes.
     *
     * @return array<string, mixed>
     */
    private function present(JoinLink $link): array
    {
        return [
            'id' => $link->id,
            'created_at' => $link->created_at->toIso8601ZuluString(),
            'expires_at' => $link->expires_at->toIso8601ZuluString(),
            'uses_count' => $link->uses_count,
        ];
    }
}
