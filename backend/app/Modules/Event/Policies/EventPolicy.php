<?php

declare(strict_types=1);

namespace App\Modules\Event\Policies;

use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\Event;
use App\Modules\User\Models\User;

/**
 * Droits sur un evenement. Les non-membres sont deja ecartes (404) au chargement de l'evenement.
 */
final class EventPolicy
{
    /**
     * Consultation : tous les membres.
     */
    public function view(User $user, Event $event): bool
    {
        return $event->roleOf($user) !== null;
    }

    /**
     * Modification : organisateur principal.
     */
    public function update(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }

    /**
     * Gestion des participants et de leurs liens : organisateur principal, puis permissions en phase 5.
     */
    public function manageParticipants(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }

    /**
     * Gestion des activites et du planning : organisateur principal, puis permissions en phase 5.
     */
    public function manageProgram(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }

    /**
     * Gestion des depenses, remboursements et cloture : organisateur principal, puis permissions en phase 5.
     */
    public function manageFinances(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }

    /**
     * Suppression : organisateur principal.
     */
    public function delete(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }
}
