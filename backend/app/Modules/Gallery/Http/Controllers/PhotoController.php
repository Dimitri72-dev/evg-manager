<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Gallery\Actions\AddPhoto;
use App\Modules\Gallery\Enums\PhotoSize;
use App\Modules\Gallery\Http\Requests\PhotoRequest;
use App\Modules\Gallery\Http\Requests\PhotoVisibilityRequest;
use App\Modules\Gallery\Models\Photo;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use App\Shared\Visibility\Visibility;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Galerie d'un evenement, cote organisateurs.
 */
final class PhotoController
{
    /**
     * Liste toutes les photos, de la plus recente a la plus ancienne. Leur nombre est limite par un quota.
     */
    public function index(Event $event, #[CurrentUser] User $user): JsonResponse
    {
        $moderates = $user->can('update', $event);

        return response()->json(['data' => Photo::where('event_id', $event->id)->with('participant')
            ->orderByDesc('id')->get()
            ->map(fn (Photo $photo): array => [
                'id' => $photo->id,
                'width' => $photo->width,
                'height' => $photo->height,
                'author' => $photo->participant?->display_name,
                'show_honoree' => $photo->visibility === Visibility::Everyone,
                'can_edit' => $moderates || $this->isAuthor($photo, $user),
            ])]);
    }

    /**
     * Ajoute une photo.
     */
    public function store(PhotoRequest $request, Event $event, #[CurrentUser] User $user, AddPhoto $add): JsonResponse
    {
        $author = $event->participants()->firstWhere('user_id', $user->id);
        $photo = $add->handle($event, $author, $request->photo(), $request->visibility());

        return response()->json(['data' => ['id' => $photo->id]], 201);
    }

    /**
     * Sert une image.
     */
    public function show(Event $event, Photo $photo, PhotoSize $size): BaseResponse
    {
        return $photo->file($size);
    }

    /**
     * Montre ou cache toutes les photos au futur marie.
     */
    public function updateAll(PhotoVisibilityRequest $request, Event $event): Response
    {
        Photo::where('event_id', $event->id)->update(['visibility' => $request->visibility()]);

        return response()->noContent();
    }

    /**
     * Montre ou cache une photo au futur marie.
     */
    public function update(PhotoVisibilityRequest $request, Event $event, Photo $photo, #[CurrentUser] User $user): Response
    {
        $this->ensureCanEdit($event, $photo, $user);
        $photo->update(['visibility' => $request->visibility()]);

        return response()->noContent();
    }

    /**
     * Supprime une photo.
     */
    public function destroy(Event $event, Photo $photo, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $this->ensureCanEdit($event, $photo, $user);
        $photo->erase();
        $audit->record(AuditAction::PhotoDeleted, $user, $photo, eventId: $event->id);

        return response()->noContent();
    }

    /**
     * Reserve une photo a son auteur et aux organisateurs qui peuvent modifier l'evenement.
     */
    private function ensureCanEdit(Event $event, Photo $photo, User $user): void
    {
        abort_unless($user->can('update', $event) || $this->isAuthor($photo, $user), 403);
    }

    /**
     * Indique si l'utilisateur a envoye cette photo.
     */
    private function isAuthor(Photo $photo, User $user): bool
    {
        return $photo->participant?->user_id === $user->id;
    }
}
