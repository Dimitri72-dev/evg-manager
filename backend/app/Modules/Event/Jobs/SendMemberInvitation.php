<?php

declare(strict_types=1);

namespace App\Modules\Event\Jobs;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\Event\Notifications\CoOrganizerInvitation;
use App\Modules\Participant\Enums\InvitationStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Support\Facades\Notification;

/**
 * Previent une personne invitee a co-organiser un evenement.
 */
final class SendMemberInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        #[WithoutRelations]
        public readonly MemberInvitation $invitation,
    ) {}

    /**
     * Delais avant chaque nouvel essai, en secondes.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    /**
     * Envoie l'email, sauf s'il l'a deja ete.
     */
    public function handle(): void
    {
        if ($this->invitation->status !== InvitationStatus::Sending) {
            return;
        }
        $event = $this->invitation->event;
        $owner = $event->members()->where('role', EventRole::Owner)->with('user')->sole()->user;

        Notification::route('mail', $this->invitation->email)->notifyNow(new CoOrganizerInvitation($owner->name, $event->name));
        $this->invitation->update(['status' => InvitationStatus::Sent]);
    }

    /**
     * Signale l'echec definitif a l'organisateur.
     */
    public function failed(): void
    {
        MemberInvitation::whereKey($this->invitation->id)
            ->where('status', InvitationStatus::Sending)
            ->update(['status' => InvitationStatus::Failed]);
    }
}
