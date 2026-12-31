<?php

declare(strict_types=1);

namespace App\Modules\Event\Actions;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Retire un co-organisateur, a la demande de l'organisateur principal ou de l'interesse.
 */
final readonly class RemoveMember
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Coupe l'acces des la requete suivante. La fiche participant reste : la personne peut venir sans organiser.
     *
     * @throws ConflictHttpException l'organisateur principal ne peut pas etre retire
     */
    public function handle(Event $event, EventMember $member, User $author): void
    {
        if ($member->role === EventRole::Owner) {
            throw new ConflictHttpException(__('event.owner_cannot_leave'));
        }

        DB::transaction(function () use ($event, $member, $author): void {
            $member->delete();
            $event->participants()->where('user_id', $member->user_id)->update(['user_id' => null]);
            $this->audit->record(AuditAction::MemberRemoved, $author, $member, eventId: $event->id);
        });
    }
}
