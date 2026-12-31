<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers;

use App\Modules\Event\Actions\CreateEvent;
use App\Modules\Event\Actions\DeleteEvent;
use App\Modules\Event\Http\Requests\DeleteEventRequest;
use App\Modules\Event\Http\Requests\EventRequest;
use App\Modules\Event\Http\Resources\EventResource;
use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Evenements de l'utilisateur connecte.
 */
final class EventController
{
    /**
     * Liste ses evenements : d'abord ceux sans date, puis du plus lointain au plus ancien.
     */
    public function index(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return EventResource::collection(
            Event::organizedBy($user)->with('members')->orderByDesc('starts_at')->orderByDesc('id')->paginate(25),
        );
    }

    /**
     * Cree un evenement.
     */
    public function store(EventRequest $request, #[CurrentUser] User $user, CreateEvent $createEvent): JsonResponse
    {
        return (new EventResource($createEvent->handle($user, $request->eventData())))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Affiche un evenement.
     */
    public function show(Event $event): EventResource
    {
        return new EventResource($event);
    }

    /**
     * Modifie un evenement.
     */
    public function update(EventRequest $request, Event $event): EventResource
    {
        // Un changement de fuseau modifie aussi le planning : tout ou rien.
        DB::transaction(fn (): bool => $event->update($request->eventData()));

        return new EventResource($event);
    }

    /**
     * Supprime un evenement et toutes ses donnees.
     */
    public function destroy(DeleteEventRequest $request, Event $event, #[CurrentUser] User $user, DeleteEvent $deleteEvent): Response
    {
        $deleteEvent->handle($event, $user);

        return response()->noContent();
    }
}
