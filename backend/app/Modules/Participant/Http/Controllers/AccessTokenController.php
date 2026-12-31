<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Actions\CreateAccessLink;
use App\Modules\Participant\Actions\RevokeAccess;
use App\Modules\Participant\Http\Requests\CreateAccessLinkRequest;
use App\Modules\Participant\Http\Resources\AccessTokenResource;
use App\Modules\Participant\Models\AccessToken;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Liens prives d'un participant.
 */
final class AccessTokenController
{
    /**
     * Liste les liens utilisables.
     */
    public function index(Event $event, Participant $participant): AnonymousResourceCollection
    {
        return AccessTokenResource::collection(
            $participant->accessTokens()->usable()->orderByDesc('created_at')->orderByDesc('id')->get(),
        );
    }

    /**
     * Cree un lien ; "url" n'est renvoyee que cette fois.
     */
    public function store(
        CreateAccessLinkRequest $request,
        Event $event,
        Participant $participant,
        #[CurrentUser] User $user,
        CreateAccessLink $createLink,
    ): JsonResponse {
        ['token' => $token, 'url' => $url] = $createLink->handle($participant, $user);

        return (new AccessTokenResource($token))->additional(['url' => $url])->response()->setStatusCode(201);
    }

    /**
     * Revoque un lien.
     */
    public function destroy(Event $event, Participant $participant, AccessToken $accessToken, #[CurrentUser] User $user, RevokeAccess $revoke): Response
    {
        $revoke->one($accessToken, $user);

        return response()->noContent();
    }
}
