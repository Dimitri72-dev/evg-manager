<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Http\Controllers;

use App\Modules\Accommodation\Queries\GuestAccommodations;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Logements, cote participant.
 */
final class GuestAccommodationController
{
    /**
     * Liste les logements qui lui sont destines, et sa chambre.
     */
    public function __invoke(Request $request, GuestAccommodations $accommodations): JsonResponse
    {
        return response()->json(['data' => $accommodations->handle(AuthenticateGuest::participant($request))]);
    }
}
