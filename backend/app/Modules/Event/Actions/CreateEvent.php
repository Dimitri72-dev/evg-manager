<?php

declare(strict_types=1);

namespace App\Modules\Event\Actions;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Participant\Actions\AddUserAsParticipant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Cree un evenement ; son createur en devient l'organisateur principal et le premier participant.
 */
final readonly class CreateEvent
{
    public function __construct(
        private AddUserAsParticipant $addParticipant,
        private AuditLogger $audit,
    ) {}

    /**
     * Enregistre l'evenement.
     *
     * @param  array<string, mixed>  $data  donnees validees
     */
    public function handle(User $owner, array $data): Event
    {
        return DB::transaction(function () use ($owner, $data): Event {
            $event = Event::create($data);
            $event->members()->create(['user_id' => $owner->id, 'role' => EventRole::Owner]);
            $this->addParticipant->handle($event, $owner);
            $this->audit->record(AuditAction::EventCreated, $owner, $event, eventId: $event->id);

            // Relecture : recupere les valeurs par defaut de la base.
            return $event->refresh();
        });
    }
}
