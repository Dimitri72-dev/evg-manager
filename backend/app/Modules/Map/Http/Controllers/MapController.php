<?php

declare(strict_types=1);

namespace App\Modules\Map\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Map\Queries\MapPoints;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Carte des lieux d'un evenement.
 */
final class MapController
{
    /**
     * Liste les lieux, pour les organisateurs.
     */
    public function index(Event $event, MapPoints $points): JsonResponse
    {
        return response()->json(['data' => $points->forOrganizers($event)]);
    }

    /**
     * Liste les lieux que le participant peut voir.
     */
    public function guest(Request $request, MapPoints $points): JsonResponse
    {
        return response()->json(['data' => $points->forGuest(AuthenticateGuest::participant($request))]);
    }
}
