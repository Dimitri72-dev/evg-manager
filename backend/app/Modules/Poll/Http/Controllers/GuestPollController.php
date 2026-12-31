<?php

declare(strict_types=1);

namespace App\Modules\Poll\Http\Controllers;

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Poll\Actions\CastVote;
use App\Modules\Poll\Http\Requests\VoteRequest;
use App\Modules\Poll\Models\Poll;
use App\Modules\Poll\Queries\PollList;
use App\Shared\Visibility\Visibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sondages, cote participant.
 */
final class GuestPollController
{
    /**
     * Liste les sondages auxquels il peut repondre.
     */
    public function index(Request $request, PollList $polls): JsonResponse
    {
        return response()->json(['data' => $polls->forGuest(AuthenticateGuest::participant($request))]);
    }

    /**
     * Enregistre son vote. Un sondage qui ne lui est pas destine n'existe pas pour lui (404).
     */
    public function vote(VoteRequest $request, string $pollId, CastVote $cast, PollList $polls): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);
        $poll = Poll::where('event_id', $participant->event_id)
            ->whereIn('visibility', Visibility::visibleTo($participant->is_honoree))
            ->findOrFail($pollId);
        $cast->handle($poll, $participant, $request->optionIds());

        return response()->json(['data' => $polls->forGuest($participant)]);
    }
}
