<?php

declare(strict_types=1);

namespace App\Modules\Participant\Jobs;

use App\Modules\Participant\Actions\CreateAccessLink;
use App\Modules\Participant\Actions\RevokeAccess;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Models\Participant;
use App\Modules\Participant\Notifications\Invitation;
use App\Modules\User\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Envoie son lien prive a un participant.
 *
 * Le lien est cree ici et non a la demande : son jeton ne passe jamais par la file d'attente.
 */
final class SendInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        #[WithoutRelations]
        public readonly Participant $participant,
        #[WithoutRelations]
        public readonly User $author,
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
     * Envoie l'invitation, sauf si elle l'a deja ete ou n'est plus possible.
     *
     * @throws Throwable echec de l'envoi
     */
    public function handle(CreateAccessLink $createLink, RevokeAccess $revoke): void
    {
        $participant = $this->participant;

        if ($participant->invitation_status !== InvitationStatus::Sending) {
            return;
        }
        // La fiche a pu changer depuis la demande.
        if ($participant->email === null || ! $participant->canBeInvitedByEmail()) {
            $participant->update(['invitation_status' => null]);

            return;
        }

        ['token' => $token, 'url' => $url] = $createLink->handle($participant, $this->author);

        try {
            Notification::route('mail', $participant->email)->notifyNow(
                new Invitation($participant->display_name, $this->author->name, $participant->event->name, $url),
            );
        } catch (Throwable $exception) {
            $revoke->one($token, $this->author);

            throw $exception;
        }

        $participant->update(['invitation_status' => InvitationStatus::Sent, 'invitation_sent_at' => now()]);
    }

    /**
     * Signale l'echec definitif a l'organisateur.
     */
    public function failed(): void
    {
        Participant::whereKey($this->participant->id)
            ->where('invitation_status', InvitationStatus::Sending)
            ->update(['invitation_status' => InvitationStatus::Failed]);
    }
}
