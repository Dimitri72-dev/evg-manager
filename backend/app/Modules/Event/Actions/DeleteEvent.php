<?php

declare(strict_types=1);

namespace App\Modules\Event\Actions;

use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Supprime definitivement un evenement et toutes ses donnees.
 */
final readonly class DeleteEvent
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Efface l'evenement ; la base supprime en cascade tout ce qui en depend.
     *
     * @param  User|null  $author  null pour une purge automatique
     */
    public function handle(Event $event, ?User $author): void
    {
        DB::transaction(function () use ($event, $author): void {
            $event->delete();
            $this->audit->record(AuditAction::EventDeleted, $author, $event);
        });
    }
}
