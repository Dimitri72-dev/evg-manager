<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Participant\Actions\OpenGuestAccess;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Participant\Http\Requests\GuestProfileRequest;
use App\Modules\Participant\Http\Requests\OpenGuestAccessRequest;
use App\Modules\Participant\Http\Requests\RsvpRequest;
use App\Modules\Participant\Http\Resources\GuestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

/**
 * Espace d'un participant, sans compte.
 */
final class GuestController
{
    private const COOKIE_PATH = '/api/v1/guest';

    /**
     * Echange le jeton du lien contre un cookie inaccessible au JavaScript, valable autant que le lien.
     *
     * L'attribut Secure suit la configuration de session et, a defaut, s'active de lui-meme en HTTPS.
     */
    public function open(OpenGuestAccessRequest $request, OpenGuestAccess $openAccess): JsonResponse
    {
        $secret = $request->string('token')->toString();
        $access = $openAccess->handle($secret);

        return (new GuestResource($access->participant))->response()->withCookie(Cookie::make(
            AuthenticateGuest::COOKIE,
            $secret,
            (int) now()->diffInMinutes($access->expires_at),
            self::COOKIE_PATH,
            httpOnly: true,
            sameSite: 'lax',
        ));
    }

    /**
     * Affiche l'espace du participant.
     */
    public function show(Request $request): GuestResource
    {
        return new GuestResource(AuthenticateGuest::participant($request));
    }

    /**
     * Oublie le participant sur cet appareil ; le lien reste valable.
     */
    public function close(): Response
    {
        return response()->noContent()->withCookie(Cookie::forget(AuthenticateGuest::COOKIE, self::COOKIE_PATH));
    }

    /**
     * Enregistre la reponse a l'invitation.
     */
    public function rsvp(RsvpRequest $request): GuestResource
    {
        $participant = AuthenticateGuest::participant($request);
        $status = ParticipantStatus::from($request->string('status')->toString());
        $participant->update(['status' => $status, 'responded_at' => $status->isAnswer() ? now() : null]);

        return new GuestResource($participant);
    }

    /**
     * Enregistre les coordonnees et remarques du participant.
     */
    public function update(GuestProfileRequest $request): GuestResource
    {
        $participant = AuthenticateGuest::participant($request);
        $participant->fill($request->validated());

        // Aucun lien n'a ete envoye a la nouvelle adresse, et un rappel ne doit pas en envoyer un.
        if ($participant->isDirty('email')) {
            $participant->fill(['invitation_status' => null, 'invitation_sent_at' => null]);
        }
        $participant->save();

        return new GuestResource($participant);
    }
}
