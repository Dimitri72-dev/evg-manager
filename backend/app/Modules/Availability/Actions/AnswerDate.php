<?php

declare(strict_types=1);

namespace App\Modules\Availability\Actions;

use App\Modules\Availability\Enums\Answer;
use App\Modules\Availability\Models\DateAnswer;
use App\Modules\Availability\Models\DateOption;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\Participant;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Enregistre la disponibilite d'un participant.
 */
final readonly class AnswerDate
{
    /**
     * Remplace la reponse precedente, tant que la date de l'evenement n'est pas fixee.
     *
     * @throws ConflictHttpException
     */
    public function handle(Event $event, DateOption $option, Participant $participant, Answer $answer): void
    {
        if ($event->starts_at !== null) {
            throw new ConflictHttpException(__('availability.date_set'));
        }

        // Une seule instruction : deux appuis rapides ne se genent pas.
        DateAnswer::upsert([[
            'event_id' => $event->id,
            'date_option_id' => $option->id,
            'participant_id' => $participant->id,
            'answer' => $answer->value,
        ]], ['date_option_id', 'participant_id'], ['answer']);
    }
}
