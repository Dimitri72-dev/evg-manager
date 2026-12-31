<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Actions\SaveParticipant;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Http\Requests\ParticipantRequest;
use App\Modules\Participant\Http\Resources\ParticipantResource;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Participants d'un evenement, cote organisateurs.
 */
final class ParticipantController
{
    /**
     * Liste les participants par ordre alphabetique.
     */
    public function index(Event $event): AnonymousResourceCollection
    {
        $participants = $event->participants()->orderBy('display_name')->orderBy('id')->paginate(50);
        $participants->each(fn (Participant $participant) => $participant->setRelation('event', $event));

        return ParticipantResource::collection($participants);
    }

    /**
     * Ajoute un participant.
     */
    public function store(ParticipantRequest $request, Event $event, SaveParticipant $save): JsonResponse
    {
        $participant = $save->handle($event, new Participant(['status' => ParticipantStatus::Invited]), $request->validated());

        return (new ParticipantResource($participant))->response()->setStatusCode(201);
    }

    /**
     * Affiche un participant.
     */
    public function show(Event $event, Participant $participant): ParticipantResource
    {
        return new ParticipantResource($participant->setRelation('event', $event));
    }

    /**
     * Modifie un participant.
     */
    public function update(ParticipantRequest $request, Event $event, Participant $participant, SaveParticipant $save): ParticipantResource
    {
        return new ParticipantResource($save->handle($event, $participant, $request->validated()));
    }

    /**
     * Supprime un participant et ses liens. Un organisateur garde toujours sa fiche.
     */
    public function destroy(Event $event, Participant $participant, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        if ($participant->setRelation('event', $event)->isOrganizer()) {
            throw new ConflictHttpException(__('participant.organizer_required'));
        }
        $participant->delete();
        $audit->record(AuditAction::ParticipantDeleted, $user, $participant, eventId: $event->id);

        return response()->noContent();
    }
}
