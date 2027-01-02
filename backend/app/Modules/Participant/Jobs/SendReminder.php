<?php

declare(strict_types=1);

namespace App\Modules\Participant\Jobs;

use App\Modules\Participant\Actions\CreateAccessLink;
use App\Modules\Participant\Actions\RevokeAccess;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Enums\ReminderKind;
use App\Modules\Participant\Models\Participant;
use App\Modules\Participant\Notifications\Reminder;
use App\Modules\Participant\Queries\FindReminders;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Envoie un rappel a un participant.
 */
final class SendReminder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        #[WithoutRelations]
        public readonly Participant $participant,
        public readonly ReminderKind $kind,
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
     * Envoie le rappel, sauf si la situation a change depuis la demande.
     *
     * @throws Throwable echec de l'envoi
     */
    public function handle(FindReminders $find, CreateAccessLink $createLink, RevokeAccess $revoke): void
    {
        $participant = $this->participant;

        if ($participant->email === null || ! $find->isAllowed($participant, $this->kind)) {
            return;
        }

        // Un lien ne part que vers l'adresse choisie par l'organisateur, jamais vers celle saisie dans l'espace.
        $link = $participant->invitation_status === InvitationStatus::Sent ? $createLink->handle($participant) : null;

        try {
            Notification::route('mail', $participant->email)->notifyNow(new Reminder($participant, $this->kind, $link['url'] ?? null));
        } catch (Throwable $exception) {
            if ($link !== null) {
                $revoke->one($link['token']);
            }

            throw $exception;
        }
    }
}
