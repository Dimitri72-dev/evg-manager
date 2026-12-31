<?php

declare(strict_types=1);

namespace App\Modules\Transport\Http\Controllers;

use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Transport\Actions\TakeSeat;
use App\Modules\Transport\Queries\GuestTrips;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Trajets, cote participant. Il ne peut inscrire ou retirer que lui-meme.
 */
final class GuestTripController
{
    public function __construct(private GuestTrips $trips) {}

    /**
     * Liste les trajets qui lui sont destines.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->trips->handle(AuthenticateGuest::participant($request))]);
    }

    /**
     * Prend une place, une fois sa venue confirmee et avant le depart.
     */
    public function join(Request $request, string $tripId, TakeSeat $take): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);
        $trip = $this->trips->query($participant)->findOrFail($tripId);
        if ($participant->status !== ParticipantStatus::Confirmed) {
            throw new ConflictHttpException(__('transport.confirm_first'));
        }
        if ($trip->departs_at?->isPast() === true) {
            throw new ConflictHttpException(__('transport.departed'));
        }
        $take->handle($trip, $participant);

        return $this->index($request);
    }

    /**
     * Libere sa place.
     */
    public function leave(Request $request, string $tripId): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);
        $this->trips->query($participant)->findOrFail($tripId)->passengers()->where('participant_id', $participant->id)->delete();

        return $this->index($request);
    }
}
