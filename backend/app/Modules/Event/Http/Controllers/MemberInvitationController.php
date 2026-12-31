<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers;

use App\Modules\Event\Actions\AcceptInvitation;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Models\EventMember;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Invitations recues par l'utilisateur connecte.
 */
final class MemberInvitationController
{
    /**
     * Liste ses invitations en attente.
     */
    public function index(#[CurrentUser] User $user): JsonResponse
    {
        $invitations = MemberInvitation::acceptableBy($user)->with('event.members.user')->oldest()->oldest('id')->get();

        return response()->json(['data' => $invitations->map(fn (MemberInvitation $invitation): array => [
            'id' => $invitation->id,
            'event_name' => $invitation->event->name,
            'owner_name' => $invitation->event->members->firstOrFail(fn (EventMember $member): bool => $member->role === EventRole::Owner)->user->name,
        ])]);
    }

    /**
     * Accepte une invitation.
     */
    public function accept(string $invitationId, #[CurrentUser] User $user, AcceptInvitation $accept): JsonResponse
    {
        return response()->json(['data' => ['event_id' => $accept->handle($invitationId, $user)]]);
    }

    /**
     * Refuse une invitation, qui disparait.
     */
    public function decline(string $invitationId, #[CurrentUser] User $user): Response
    {
        MemberInvitation::acceptableBy($user)->findOrFail($invitationId)->delete();

        return response()->noContent();
    }
}
