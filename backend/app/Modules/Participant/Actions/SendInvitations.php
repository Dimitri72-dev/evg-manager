<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Jobs\SendInvitation;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use App\Shared\Mail\InvitationQuota;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Met en file d'attente les invitations par email demandees par un organisateur.
 */
final readonly class SendInvitations
{
    public function __construct(private InvitationQuota $quota) {}

    /**
     * Verifie toute la demande avant le premier envoi.
     *
     * @param  list<string>  $participantIds
     *
     * @throws ValidationException un participant est inconnu ou ne peut pas etre invite
     * @throws TooManyRequestsHttpException limite quotidienne atteinte
     */
    public function handle(Event $event, array $participantIds, User $author): void
    {
        $participants = $event->participants()->whereKey($participantIds)->get();
        $participants->each(fn (Participant $participant) => $participant->setRelation('event', $event));

        if ($participants->count() !== count($participantIds)
            || ! $participants->every(fn (Participant $participant): bool => $participant->canBeInvitedByEmail())) {
            throw ValidationException::withMessages(['participant_ids' => __('participant.cannot_invite')]);
        }
        $this->quota->consume($author->id, array_values($participants->map(fn (Participant $participant): string => (string) $participant->email)->all()));

        foreach ($participants as $participant) {
            $participant->update(['invitation_status' => InvitationStatus::Sending]);
            SendInvitation::dispatch($participant, $author);
        }
    }
}
