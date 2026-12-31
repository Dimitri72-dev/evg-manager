<?php

declare(strict_types=1);

namespace App\Modules\Participant\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Enums\ParticipantStatus;
use App\Modules\Participant\Models\JoinRequest;
use App\Modules\Participant\Models\Participant;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Accepte une demande : la personne recoit son lien prive par email, ce qui prouve que l'adresse est la sienne.
 */
final readonly class ApproveJoinRequest
{
    public function __construct(private SendInvitations $sendInvitations) {}

    /**
     * Reprend la fiche qui porte deja cette adresse, sinon en cree une, puis envoie l'invitation.
     *
     * @throws ConflictHttpException adresse d'un organisateur ou du futur marie
     */
    public function handle(Event $event, JoinRequest $request, User $author): void
    {
        DB::transaction(function () use ($event, $request, $author): void {
            // Verrou : deux organisateurs ne peuvent pas accepter la meme demande.
            $request = $event->joinRequests()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            $participant = $event->participants()->whereRaw('lower(email) = ?', [$request->email])->oldest()->oldest('id')->first()
                ?? Participant::create([
                    'event_id' => $event->id,
                    'display_name' => $request->display_name,
                    'email' => $request->email,
                    'status' => ParticipantStatus::Invited,
                ]);
            if (! $participant->setRelation('event', $event)->canBeInvitedByEmail()) {
                throw new ConflictHttpException(__('participant.join.cannot_approve'));
            }

            $this->sendInvitations->handle($event, [$participant->id], $author);
            $request->delete();
        });
    }
}
