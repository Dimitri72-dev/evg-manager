<?php

declare(strict_types=1);

namespace App\Modules\Activity\Http\Controllers;

use App\Modules\Activity\Actions\CreateActivity;
use App\Modules\Activity\Actions\OrderActivities;
use App\Modules\Activity\Http\Requests\ActivityRequest;
use App\Modules\Activity\Http\Requests\OrderActivitiesRequest;
use App\Modules\Activity\Http\Resources\ActivityResource;
use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Catalogue d'activites d'un evenement, cote organisateurs.
 */
final class ActivityController
{
    /**
     * Liste toutes les activites, dans l'ordre choisi.
     */
    public function index(Event $event): AnonymousResourceCollection
    {
        return ActivityResource::collection($event->activities()->orderBy('position')->orderBy('id')->get());
    }

    /**
     * Ajoute une activite.
     */
    public function store(ActivityRequest $request, Event $event, CreateActivity $create): JsonResponse
    {
        return (new ActivityResource($create->handle($event, $request->activityData())))->response()->setStatusCode(201);
    }

    /**
     * Remplace la fiche d'une activite.
     */
    public function update(ActivityRequest $request, Event $event, Activity $activity): ActivityResource
    {
        $activity->update($request->activityData());

        return new ActivityResource($activity);
    }

    /**
     * Classe les activites.
     */
    public function order(OrderActivitiesRequest $request, Event $event, OrderActivities $order): Response
    {
        $order->handle($event, $request->ids());

        return response()->noContent();
    }

    /**
     * Supprime une activite absente du planning.
     */
    public function destroy(Event $event, Activity $activity, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        if ($event->scheduleItems()->where('activity_id', $activity->id)->exists()) {
            throw new ConflictHttpException(__('activity.scheduled'));
        }
        $activity->delete();
        $audit->record(AuditAction::ActivityDeleted, $user, $activity, eventId: $event->id);

        return response()->noContent();
    }
}
