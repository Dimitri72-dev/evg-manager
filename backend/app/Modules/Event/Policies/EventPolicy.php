<?php

declare(strict_types=1);

namespace App\Modules\Event\Policies;

use App\Modules\Event\Enums\EventPermission;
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
        return $event->memberFor($user) !== null;
    }

    /**
     * Modification des informations de l'evenement, des dates candidates et des contacts utiles.
     */
    public function update(User $user, Event $event): bool
    {
        return $this->allows($user, $event, EventPermission::Details);
    }

    /**
     * Gestion des participants et de leurs liens.
     */
    public function manageParticipants(User $user, Event $event): bool
    {
        return $this->allows($user, $event, EventPermission::Participants);
    }

    /**
     * Gestion des activites, du planning et des sondages.
     */
    public function manageProgram(User $user, Event $event): bool
    {
        return $this->allows($user, $event, EventPermission::Program);
    }

    /**
     * Gestion des logements, des chambres et des trajets.
     */
    public function manageLogistics(User $user, Event $event): bool
    {
        return $this->allows($user, $event, EventPermission::Logistics);
    }

    /**
     * Gestion du budget, des depenses, des remboursements et de la cloture.
     */
    public function manageFinances(User $user, Event $event): bool
    {
        return $this->allows($user, $event, EventPermission::Finances);
    }

    /**
     * Gestion des taches : tous les membres, car la preparation se partage.
     */
    public function manageTasks(User $user, Event $event): bool
    {
        return $event->memberFor($user) !== null;
    }

    /**
     * Vote aux sondages et disponibilites : tous les membres.
     */
    public function vote(User $user, Event $event): bool
    {
        return $event->memberFor($user) !== null;
    }

    /**
     * Ajout de photos et gestion des siennes : tous les membres.
     */
    public function sharePhotos(User $user, Event $event): bool
    {
        return $event->memberFor($user) !== null;
    }

    /**
     * Gestion des co-organisateurs : organisateur principal, sans delegation possible.
     */
    public function manageMembers(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }

    /**
     * Suppression : organisateur principal, sans delegation possible.
     */
    public function delete(User $user, Event $event): bool
    {
        return $event->roleOf($user) === EventRole::Owner;
    }

    /**
     * Verifie une permission deleguable.
     */
    private function allows(User $user, Event $event, EventPermission $permission): bool
    {
        return $event->memberFor($user)?->allows($permission) ?? false;
    }
}
