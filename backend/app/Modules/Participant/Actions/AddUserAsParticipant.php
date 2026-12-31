<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;

/**
 * Donne une fiche participant a un organisateur, present d'office.
 */
final readonly class AddUserAsParticipant
{
    /**
     * Rattache la fiche qui porte deja son adresse, sinon en cree une : personne ne doit compter deux fois.
     *
     * La fiche rattachee garde sa reponse. Celle du futur marie n'est jamais rattachee.
     */
    public function handle(Event $event, User $user): Participant
    {
        $existing = $event->participants()->whereNull('user_id')->where('is_honoree', false)
            ->whereRaw('lower(email) = ?', [$user->email])->oldest()->oldest('id')->first();

        if ($existing !== null) {
            $existing->forceFill(['user_id' => $user->id])->save();

            return $existing;
        }

        return Participant::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'display_name' => $user->name,
            'status' => ParticipantStatus::Confirmed,
        ]);
    }
}
