<?php

declare(strict_types=1);

namespace App\Modules\Poll\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Shared\Http\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Validator;

/**
 * Lit la date limite d'un sondage, saisie en heure locale de l'evenement.
 */
trait ReadsDeadline
{
    /**
     * Refuse une date limite deja passee.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->deadline()?->isPast() === true) {
                $validator->errors()->add('closes_at', __('poll.deadline_passed'));
            }
        }];
    }

    /**
     * Date limite en UTC, ou null.
     */
    public function deadline(): ?CarbonImmutable
    {
        /** @var Event $event */
        $event = $this->route('event');

        return LocalTime::toUtc($this->input('closes_at'), $event->timezone);
    }
}
