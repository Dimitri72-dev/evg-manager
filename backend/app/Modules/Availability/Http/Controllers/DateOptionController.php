<?php

declare(strict_types=1);

namespace App\Modules\Availability\Http\Controllers;

use App\Modules\Availability\Actions\AnswerDate;
use App\Modules\Availability\Http\Requests\AnswerRequest;
use App\Modules\Availability\Http\Requests\DateOptionRequest;
use App\Modules\Availability\Models\DateOption;
use App\Modules\Availability\Queries\AvailabilitySummary;
use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Dates candidates, cote organisateurs.
 */
final class DateOptionController
{
    private const MAX_PER_EVENT = 30;

    /**
     * Affiche la synthese des disponibilites.
     */
    public function index(Event $event, #[CurrentUser] User $user, AvailabilitySummary $summary): JsonResponse
    {
        return response()->json(['data' => $summary->handle($event, $user)]);
    }

    /**
     * Propose une date.
     */
    public function store(DateOptionRequest $request, Event $event): JsonResponse
    {
        if ($event->dateOptions()->count() >= self::MAX_PER_EVENT) {
            throw new ConflictHttpException(__('availability.too_many'));
        }

        return response()->json(['data' => ['id' => $event->dateOptions()->create($request->period())->id]], 201);
    }

    /**
     * Retire une date et ses reponses.
     */
    public function destroy(Event $event, DateOption $dateOption, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $dateOption->delete();
        $audit->record(AuditAction::DateOptionDeleted, $user, $dateOption, eventId: $event->id);

        return response()->noContent();
    }

    /**
     * Enregistre la disponibilite de l'organisateur, par sa fiche participant.
     */
    public function answer(AnswerRequest $request, Event $event, DateOption $dateOption, #[CurrentUser] User $user, AnswerDate $answer): Response
    {
        $participant = $event->participants()->where('user_id', $user->id)->first()
            ?? throw new ConflictHttpException(__('availability.not_participant'));
        $answer->handle($event, $dateOption, $participant, $request->answer());

        return response()->noContent();
    }
}
