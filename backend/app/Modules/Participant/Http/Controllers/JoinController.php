<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Participant\Actions\RequestToJoin;
use App\Modules\Participant\Http\Requests\JoinRequestRequest;
use App\Modules\Participant\Http\Requests\OpenGuestAccessRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Demande de participation par un lien de groupe, sans compte.
 */
final class JoinController
{
    /**
     * Montre le nom de l'evenement, et rien d'autre : le lien peut circuler hors du groupe.
     */
    public function show(OpenGuestAccessRequest $request, RequestToJoin $join): JsonResponse
    {
        return response()->json(['data' => ['event_name' => $join->link($request->string('token')->value())->event->name]]);
    }

    /**
     * Depose une demande, soumise a l'accord d'un organisateur.
     */
    public function store(JoinRequestRequest $request, RequestToJoin $join): Response
    {
        $join->handle($request->string('token')->value(), $request->string('display_name')->value(), $request->string('email')->value());

        return response()->noContent(202);
    }
}
