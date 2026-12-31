<?php

declare(strict_types=1);

namespace App\Modules\Availability\Http\Controllers;

use App\Modules\Availability\Actions\AnswerDate;
use App\Modules\Availability\Http\Requests\AnswerRequest;
use App\Modules\Availability\Models\DateOption;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dates candidates, cote participant. Il ne voit que ses propres reponses.
 */
final class GuestDateController
{
    /**
     * Liste les dates proposees, tant que celle de l'evenement n'est pas fixee.
     */
    public function index(Request $request): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);
        $options = $participant->event->starts_at !== null ? collect() : $participant->event->dateOptions()
            ->with(['answers' => fn ($query) => $query->where('participant_id', $participant->id)])
            ->orderBy('starts_on')->orderBy('ends_on')->get();

        return response()->json(['data' => $options->map(fn (DateOption $option): array => [
            'id' => $option->id,
            'starts_on' => $option->starts_on->toDateString(),
            'ends_on' => $option->ends_on->toDateString(),
            'my_answer' => $option->answers->first()?->answer,
        ])]);
    }

    /**
     * Enregistre sa disponibilite.
     */
    public function answer(AnswerRequest $request, string $optionId, AnswerDate $answer): JsonResponse
    {
        $participant = AuthenticateGuest::participant($request);
        $answer->handle($participant->event, $participant->event->dateOptions()->findOrFail($optionId), $participant, $request->answer());

        return $this->index($request);
    }
}
