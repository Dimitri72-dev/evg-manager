<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\Participant\Jobs\SendInvitation;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Met en file d'attente les invitations par email demandees par un organisateur.
 */
final readonly class SendInvitations
{
    private const DAY = 86400;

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
        $this->consumeLimits($participants, $author);

        foreach ($participants as $participant) {
            $participant->update(['invitation_status' => InvitationStatus::Sending]);
            SendInvitation::dispatch($participant, $author);
        }
    }

    /**
     * Limite les envois par organisateur et par destinataire, pour que l'application ne serve pas a du spam.
     *
     * @param  Collection<int, Participant>  $participants
     */
    private function consumeLimits(Collection $participants, User $author): void
    {
        $authorKey = 'invitations:user:'.$author->id;
        $recipients = $participants
            ->countBy(fn (Participant $participant): string => 'invitations:email:'.hash('sha256', Str::lower((string) $participant->email)));

        $exceeded = RateLimiter::attempts($authorKey) + $participants->count() > config()->integer('evg.invitations_per_day')
            || $recipients->contains(fn (int $count, string $key): bool => RateLimiter::attempts($key) + $count > config()->integer('evg.invitations_per_recipient_per_day'));

        if ($exceeded) {
            throw new TooManyRequestsHttpException(message: __('participant.too_many_invitations'));
        }

        RateLimiter::increment($authorKey, self::DAY, $participants->count());
        $recipients->each(fn (int $count, string $key) => RateLimiter::increment($key, self::DAY, $count));
    }
}
