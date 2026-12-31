<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;

/**
 * Cree la fiche participant d'un organisateur, present d'office.
 */
final readonly class AddUserAsParticipant
{
    /**
     * Ajoute l'utilisateur aux participants de l'evenement.
     */
    public function handle(Event $event, User $user): Participant
    {
        return Participant::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'display_name' => $user->name,
            'status' => ParticipantStatus::Confirmed,
        ]);
    }
}
