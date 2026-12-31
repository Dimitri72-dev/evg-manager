<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Http\Controllers;

use App\Modules\Accommodation\Actions\UpdateAccommodation;
use App\Modules\Accommodation\Http\Requests\AccommodationRequest;
use App\Modules\Accommodation\Http\Resources\AccommodationResource;
use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logements d'un evenement, cote organisateurs.
 */
final class AccommodationController
{
    private const MAX_PER_EVENT = 20;

    /**
     * Liste les logements, leurs chambres et les participants a loger.
     */
    public function index(Event $event): JsonResponse
    {
        $accommodations = $event->accommodations()->with('rooms.assignments')->orderBy('check_in_at')->orderBy('id')->get();

        return response()->json(['data' => [
            'accommodations' => AccommodationResource::collection($accommodations),
            'participants' => $event->participants()->orderBy('display_name')->orderBy('id')->get(['id', 'display_name', 'status']),
        ]]);
    }

    /**
     * Ajoute un logement.
     */
    public function store(AccommodationRequest $request, Event $event): JsonResponse
    {
        if ($event->accommodations()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('accommodation.too_many'));
        }

        return response()->json(['data' => ['id' => $event->accommodations()->create($request->accommodationData())->id]], 201);
    }

    /**
     * Remplace la fiche d'un logement ; ses chambres sont conservees.
     */
    public function update(AccommodationRequest $request, Event $event, Accommodation $accommodation, UpdateAccommodation $update): Response
    {
        $update->handle($accommodation, $request->accommodationData());

        return response()->noContent();
    }

    /**
     * Supprime un logement, ses chambres et leur repartition.
     */
    public function destroy(Event $event, Accommodation $accommodation, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $accommodation->delete();
        $audit->record(AuditAction::AccommodationDeleted, $user, $accommodation, eventId: $event->id);

        return response()->noContent();
    }
}
