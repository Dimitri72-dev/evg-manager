<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Planning\Actions\ExportPlanning;
use App\Modules\Planning\Http\Requests\ExportGuestPlanningRequest;
use App\Modules\Planning\Http\Requests\ExportPlanningRequest;
use App\Shared\Visibility\Visibility;
use Illuminate\Http\Response;

/**
 * Telechargement du planning, pour un agenda ou pour l'impression.
 */
final class PlanningExportController
{
    /**
     * Exporte la version destinee au public choisi par l'organisateur.
     */
    public function show(ExportPlanningRequest $request, Event $event, ExportPlanning $export): Response
    {
        return $export->handle($event, $request->audience(), $request->exportFormat());
    }

    /**
     * Exporte ce que le participant voit deja dans son espace.
     */
    public function guest(ExportGuestPlanningRequest $request, ExportPlanning $export): Response
    {
        $participant = AuthenticateGuest::participant($request);

        return $export->handle(
            $participant->event,
            $participant->is_honoree ? Visibility::Everyone : Visibility::Participants,
            $request->exportFormat(),
        );
    }
}
