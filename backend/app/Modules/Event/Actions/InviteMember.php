<?php

declare(strict_types=1);

namespace App\Modules\Event\Actions;

use App\Modules\Event\Jobs\SendMemberInvitation;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use App\Shared\Mail\InvitationQuota;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Invite une adresse a co-organiser l'evenement. La reponse ne dit pas si cette adresse possede un compte.
 */
final readonly class InviteMember
{
    private const MAX_ORGANIZERS = 20;

    private const VALID_DAYS = 30;

    public function __construct(private InvitationQuota $quota, private AuditLogger $audit) {}

    /**
     * Enregistre l'invitation et demande son envoi. Inviter de nouveau la meme adresse remplace l'invitation.
     *
     * @param  list<string>  $permissions
     *
     * @throws ValidationException adresse deja membre, ou celle du futur marie
     * @throws ConflictHttpException trop d'organisateurs
     */
    public function handle(Event $event, string $email, array $permissions, User $author): MemberInvitation
    {
        $invitation = DB::transaction(function () use ($event, $email, $permissions, $author): MemberInvitation {
            Event::whereKey($event->id)->lockForUpdate()->sole();
            $this->ensureAllowed($event, $email);
            $this->quota->consume($author->id, [$email]);

            $invitation = $event->memberInvitations()->updateOrCreate(['email' => $email], [
                'permissions' => $permissions,
                'status' => InvitationStatus::Sending,
                'expires_at' => now()->addDays(self::VALID_DAYS),
            ]);
            $this->audit->record(AuditAction::MemberInvited, $author, $invitation, ['permissions' => $permissions], $event->id);

            return $invitation;
        });
        SendMemberInvitation::dispatch($invitation);

        return $invitation;
    }

    /**
     * Refuse les invitations sans objet ou qui trahiraient les surprises.
     */
    private function ensureAllowed(Event $event, string $email): void
    {
        if ($event->members()->whereRelation('user', 'email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('event.already_member')]);
        }
        if ($event->participants()->where('is_honoree', true)->whereRaw('lower(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('event.honoree_cannot_organize')]);
        }
        $others = $event->memberInvitations()->where('email', '!=', $email)->where('expires_at', '>', now())->count();
        if ($event->members()->count() + $others >= self::MAX_ORGANIZERS) {
            throw new ConflictHttpException(__('event.too_many_organizers'));
        }
    }
}
