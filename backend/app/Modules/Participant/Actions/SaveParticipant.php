<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ajoute ou modifie un participant pour le compte d'un organisateur.
 */
final readonly class SaveParticipant
{
    public function __construct(private RevokeAccess $revokeAccess) {}

    /**
     * Enregistre la fiche.
     *
     * @param  array<string, mixed>  $data  donnees validees
     *
     * @throws ValidationException designation impossible du futur marie
     */
    public function handle(Event $event, Participant $participant, array $data): Participant
    {
        return DB::transaction(function () use ($event, $participant, $data): Participant {
            // Verrou : deux demandes simultanees ne peuvent pas designer deux futurs maries.
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            $participant->event_id = $event->id;
            $participant->setRelation('event', $event);
            $participant->fill($data);

            if ($participant->is_honoree && $participant->isDirty('is_honoree')) {
                $this->ensureCanBeHonoree($event, $participant);
            }
            if ($participant->isDirty('status')) {
                $participant->responded_at = $participant->status->isAnswer() ? now()->toImmutable() : null;
            }

            // Le suivi concerne l'ancienne adresse : la nouvelle n'a encore rien recu.
            if ($participant->exists && $participant->isDirty('email')) {
                $participant->fill(['invitation_status' => null, 'invitation_sent_at' => null]);
            }

            $becomesHonoree = $participant->exists && $participant->is_honoree && $participant->isDirty('is_honoree');
            $participant->save();

            // Ses liens ont ete crees sans l'accord explicite requis pour le futur marie.
            if ($becomesHonoree) {
                $this->revokeAccess->all($participant);
            }

            return $participant;
        });
    }

    /**
     * Verifie qu'il n'y a pas deja un futur marie et qu'il ne s'agit pas d'un organisateur.
     */
    private function ensureCanBeHonoree(Event $event, Participant $participant): void
    {
        $error = match (true) {
            $participant->isOrganizer() => 'participant.honoree_is_organizer',
            Participant::where('event_id', $event->id)->where('is_honoree', true)->exists() => 'participant.honoree_exists',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['is_honoree' => __($error)]);
        }
    }
}
