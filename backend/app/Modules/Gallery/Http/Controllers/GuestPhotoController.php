<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Http\Controllers;

use App\Modules\Gallery\Actions\AddPhoto;
use App\Modules\Gallery\Enums\PhotoSize;
use App\Modules\Gallery\Http\Requests\PhotoRequest;
use App\Modules\Gallery\Models\Photo;
use App\Modules\Gallery\Queries\GuestGallery;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Shared\Visibility\Visibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Galerie vue par un participant. Les auteurs ne sont pas nommes : il ne connait pas la liste des invites.
 */
final class GuestPhotoController
{
    public function __construct(private readonly GuestGallery $gallery) {}

    /**
     * Liste les photos qu'il peut voir.
     */
    public function index(Request $request): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);

        return response()->json([
            'data' => $this->gallery->visibleTo($participant)->orderByDesc('id')->get()
                ->map(fn (Photo $photo): array => [
                    'id' => $photo->id,
                    'width' => $photo->width,
                    'height' => $photo->height,
                    'can_edit' => $photo->participant_id === $participant->id,
                ]),
            'meta' => ['can_upload' => $this->gallery->canUpload($participant)],
        ]);
    }

    /**
     * Ajoute une photo. Celles du futur marie sont visibles de tous, lui compris.
     */
    public function store(PhotoRequest $request, AddPhoto $add): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);
        abort_unless($this->gallery->canUpload($participant), 403);
        $visibility = $participant->is_honoree ? Visibility::Everyone : $request->visibility();
        $photo = $add->handle($participant->event, $participant, $request->photo(), $visibility);

        return response()->json(['data' => ['id' => $photo->id]], 201);
    }

    /**
     * Sert une image. Une photo cachee repond comme une photo inexistante.
     */
    public function show(Request $request, string $photo, PhotoSize $size): BaseResponse
    {
        return $this->gallery->visibleTo(AuthenticateGuest::participant($request))->findOrFail($photo)->file($size);
    }

    /**
     * Supprime une de ses photos, meme s'il ne vient plus.
     */
    public function destroy(Request $request, string $photo): Response
    {
        $participant = AuthenticateGuest::participant($request);
        Photo::where('event_id', $participant->event_id)->where('participant_id', $participant->id)->findOrFail($photo)->erase();

        return response()->noContent();
    }
}
