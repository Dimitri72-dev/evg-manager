<?php

declare(strict_types=1);

namespace App\Modules\Transport\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Transport\Actions\TakeSeat;
use App\Modules\Transport\Actions\UpdateTrip;
use App\Modules\Transport\Http\Requests\TripRequest;
use App\Modules\Transport\Http\Resources\TripResource;
use App\Modules\Transport\Models\Trip;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Trajets d'un evenement, cote organisateurs.
 */
final class TripController
{
    private const MAX_PER_EVENT = 100;

    /**
     * Liste les trajets, leurs passagers et les participants a transporter.
     */
    public function index(Event $event): JsonResponse
    {
        $trips = $event->trips()->with('passengers')->orderBy('departs_at')->orderBy('id')->get();

        return response()->json(['data' => [
            'trips' => TripResource::collection($trips),
            'participants' => $event->participants()->orderBy('display_name')->orderBy('id')->get(['id', 'display_name', 'status']),
        ]]);
    }

    /**
     * Ajoute un trajet.
     */
    public function store(TripRequest $request, Event $event): JsonResponse
    {
        if ($event->trips()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('transport.too_many'));
        }

        return response()->json(['data' => ['id' => $event->trips()->create($request->tripData())->id]], 201);
    }

    /**
     * Remplace la fiche d'un trajet ; ses passagers sont conserves.
     */
    public function update(TripRequest $request, Event $event, Trip $trip, UpdateTrip $update): Response
    {
        $update->handle($trip, $request->tripData());

        return response()->noContent();
    }

    /**
     * Supprime un trajet.
     */
    public function destroy(Event $event, Trip $trip, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $trip->delete();
        $audit->record(AuditAction::TripDeleted, $user, $trip, eventId: $event->id);

        return response()->noContent();
    }

    /**
     * Inscrit un passager. Un par un, pour ne pas ecraser une inscription faite au meme moment.
     */
    public function addPassenger(Event $event, Trip $trip, string $participantId, TakeSeat $take): Response
    {
        $take->handle($trip, $event->participants()->findOrFail($participantId));

        return response()->noContent();
    }

    /**
     * Retire un passager.
     */
    public function removePassenger(Event $event, Trip $trip, string $participantId): Response
    {
        $trip->passengers()->where('participant_id', $participantId)->delete();

        return response()->noContent();
    }
}
