<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Actions\ApproveJoinRequest;
use App\Modules\Participant\Models\JoinRequest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Demandes de participation a traiter.
 */
final class JoinRequestController
{
    /**
     * Liste les demandes, avec le nom de la fiche qui porte deja la meme adresse.
     */
    public function index(Event $event): JsonResponse
    {
        $known = $event->participants()->whereNotNull('email')->get()
            ->mapWithKeys(fn (Participant $participant): array => [Str::lower((string) $participant->email) => $participant->display_name]);

        return response()->json(['data' => $event->joinRequests()->oldest()->oldest('id')->get()->map(fn (JoinRequest $request): array => [
            'id' => $request->id,
            'display_name' => $request->display_name,
            'email' => $request->email,
            'created_at' => $request->created_at->toIso8601ZuluString(),
            'existing_name' => $known->get($request->email),
        ])]);
    }

    /**
     * Accepte une demande et envoie le lien prive par email.
     */
    public function approve(Event $event, JoinRequest $joinRequest, #[CurrentUser] User $user, ApproveJoinRequest $approve): Response
    {
        $approve->handle($event, $joinRequest, $user);

        return response()->noContent();
    }

    /**
     * Refuse une demande : elle est effacee, sans prevenir la personne.
     */
    public function destroy(Event $event, JoinRequest $joinRequest): Response
    {
        $joinRequest->delete();

        return response()->noContent();
    }
}
