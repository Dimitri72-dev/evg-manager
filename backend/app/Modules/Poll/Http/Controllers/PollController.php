<?php

declare(strict_types=1);

namespace App\Modules\Poll\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\Participant;
use App\Modules\Poll\Actions\CastVote;
use App\Modules\Poll\Actions\SavePoll;
use App\Modules\Poll\Actions\SetPollDeadline;
use App\Modules\Poll\Http\Requests\PollDeadlineRequest;
use App\Modules\Poll\Http\Requests\PollRequest;
use App\Modules\Poll\Http\Requests\VoteRequest;
use App\Modules\Poll\Models\Poll;
use App\Modules\Poll\Queries\PollList;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Sondages, cote organisateurs.
 */
final class PollController
{
    /**
     * Liste les sondages et leurs resultats.
     */
    public function index(Event $event, #[CurrentUser] User $user, PollList $polls): JsonResponse
    {
        return response()->json(['data' => $polls->forOrganizers($event, $this->voter($event, $user))]);
    }

    /**
     * Cree un sondage.
     */
    public function store(PollRequest $request, Event $event, SavePoll $save): JsonResponse
    {
        return response()->json(['data' => ['id' => $save->create($event, $request->pollData(), $request->labels())->id]], 201);
    }

    /**
     * Remplace un sondage sans vote.
     */
    public function update(PollRequest $request, Event $event, Poll $poll, SavePoll $save): Response
    {
        $save->replace($poll, $request->pollData(), $request->labels());

        return response()->noContent();
    }

    /**
     * Change la date limite, ou rouvre un sondage nominatif.
     */
    public function setDeadline(PollDeadlineRequest $request, Event $event, Poll $poll, SetPollDeadline $set): Response
    {
        $set->handle($poll, $request->deadline());

        return response()->noContent();
    }

    /**
     * Clot le sondage.
     */
    public function close(Event $event, Poll $poll, SetPollDeadline $set): Response
    {
        $set->handle($poll, CarbonImmutable::now());

        return response()->noContent();
    }

    /**
     * Supprime un sondage et ses votes.
     */
    public function destroy(Event $event, Poll $poll, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        $poll->delete();
        $audit->record(AuditAction::PollDeleted, $user, $poll, eventId: $event->id);

        return response()->noContent();
    }

    /**
     * Enregistre le vote de l'organisateur, par sa fiche participant.
     *
     * @throws ConflictHttpException sa fiche a ete supprimee
     */
    public function vote(VoteRequest $request, Event $event, Poll $poll, #[CurrentUser] User $user, CastVote $cast): Response
    {
        $voter = $this->voter($event, $user) ?? throw new ConflictHttpException(__('poll.not_participant'));
        $cast->handle($poll, $voter, $request->optionIds());

        return response()->noContent();
    }

    /**
     * Fiche participant de cet organisateur.
     */
    private function voter(Event $event, User $user): ?Participant
    {
        return $event->participants()->where('user_id', $user->id)->first();
    }
}
