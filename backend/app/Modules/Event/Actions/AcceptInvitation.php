<?php

declare(strict_types=1);

namespace App\Modules\Event\Actions;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\Participant\Actions\AddUserAsParticipant;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Fait d'un utilisateur invite un co-organisateur.
 */
final readonly class AcceptInvitation
{
    public function __construct(private AddUserAsParticipant $addParticipant, private AuditLogger $audit) {}

    /**
     * Ajoute l'utilisateur a l'organisation et renvoie l'identifiant de l'evenement.
     *
     * @throws ModelNotFoundException<MemberInvitation> invitation annulee, expiree ou destinee a un autre compte
     */
    public function handle(string $invitationId, User $user): string
    {
        return DB::transaction(function () use ($invitationId, $user): string {
            $invitation = MemberInvitation::acceptableBy($user)->lockForUpdate()->findOrFail($invitationId);
            $event = $invitation->event;
            $member = $event->members()->create([
                'user_id' => $user->id,
                'role' => EventRole::CoOrganizer,
                'permissions' => $invitation->permissions,
            ]);
            $this->addParticipant->handle($event, $user);
            $invitation->delete();
            $this->audit->record(AuditAction::MemberJoined, $user, $member, ['permissions' => $invitation->permissions], $event->id);

            return $event->id;
        });
    }
}
