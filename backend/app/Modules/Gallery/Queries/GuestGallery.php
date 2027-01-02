<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Queries;

use App\Modules\Gallery\Models\Photo;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Shared\Visibility\Visibility;
use Illuminate\Database\Eloquent\Builder;

/**
 * Photos accessibles a un participant.
 */
final readonly class GuestGallery
{
    /**
     * Ses propres photos et celles qui lui sont destinees ; rien s'il ne vient pas.
     *
     * @return Builder<Photo>
     */
    public function visibleTo(Participant $participant): Builder
    {
        return Photo::where('event_id', $participant->event_id)
            ->when(! $this->isPresent($participant), fn (Builder $query) => $query->whereRaw('false'))
            ->where(fn (Builder $query) => $query
                ->whereIn('visibility', Visibility::visibleTo($participant->is_honoree))
                ->orWhere('participant_id', $participant->id));
    }

    /**
     * Indique s'il peut ajouter des photos : une fois l'evenement commence.
     */
    public function canUpload(Participant $participant): bool
    {
        return $this->isPresent($participant) && $participant->event->starts_at?->isPast() === true;
    }

    /**
     * Le futur marie est present d'office, qu'il ait repondu ou non.
     */
    private function isPresent(Participant $participant): bool
    {
        return $participant->is_honoree || $participant->status === ParticipantStatus::Confirmed;
    }
}
