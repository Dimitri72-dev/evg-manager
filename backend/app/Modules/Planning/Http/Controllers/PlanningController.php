<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Planning\Http\Requests\ScheduleItemRequest;
use App\Modules\Planning\Http\Resources\GuestScheduleItemResource;
use App\Modules\Planning\Http\Resources\ScheduleItemResource;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\Planning\Queries\GuestSchedule;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Planning chronologique d'un evenement.
 */
final class PlanningController
{
    private const MAX_PER_EVENT = 200;

    /**
     * Liste toutes les etapes, pour les organisateurs.
     */
    public function index(Event $event): AnonymousResourceCollection
    {
        return ScheduleItemResource::collection(
            $event->scheduleItems()->with('activity')->orderBy('starts_at')->orderBy('id')->get(),
        );
    }

    /**
     * Liste les etapes que le participant peut voir.
     */
    public function guest(Request $request, GuestSchedule $schedule): AnonymousResourceCollection
    {
        return GuestScheduleItemResource::collection($schedule->handle(AuthenticateGuest::participant($request)));
    }

    /**
     * Ajoute une etape.
     */
    public function store(ScheduleItemRequest $request, Event $event): JsonResponse
    {
        if ($event->scheduleItems()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('planning.too_many'));
        }
        $item = $event->scheduleItems()->create($request->itemData());

        return (new ScheduleItemResource($item->load('activity')))->response()->setStatusCode(201);
    }

    /**
     * Remplace une etape, notamment pour la deplacer.
     */
    public function update(ScheduleItemRequest $request, Event $event, ScheduleItem $scheduleItem): ScheduleItemResource
    {
        $scheduleItem->update($request->itemData());

        return new ScheduleItemResource($scheduleItem->load('activity'));
    }

    /**
     * Retire une etape ; son activite reste au catalogue.
     */
    public function destroy(Event $event, ScheduleItem $scheduleItem, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $scheduleItem->delete();
        $audit->record(AuditAction::ScheduleItemDeleted, $user, $scheduleItem, eventId: $event->id);

        return response()->noContent();
    }
}
