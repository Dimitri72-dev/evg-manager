<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers;

use App\Modules\Event\Actions\InviteMember;
use App\Modules\Event\Actions\RemoveMember;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Event\Http\Requests\InviteMemberRequest;
use App\Modules\Event\Http\Requests\PermissionsRequest;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventMember;
use App\Modules\Event\Models\MemberInvitation;
use App\Modules\User\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Organisateurs d'un evenement, geres par l'organisateur principal.
 */
final class MemberController
{
    /**
     * Liste les organisateurs et les invitations en attente.
     */
    public function index(Event $event): JsonResponse
    {
        $members = $event->members()->with('user')->get()
            ->sortBy(fn (EventMember $member): array => [$member->role !== EventRole::Owner, $member->user->name]);

        return response()->json(['data' => [
            'members' => $members->values()->map(fn (EventMember $member): array => [
                'id' => $member->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'role' => $member->role,
                'permissions' => $member->permissions,
            ]),
            'invitations' => $event->memberInvitations()->where('expires_at', '>', now())->orderBy('email')->get()
                ->map(fn (MemberInvitation $invitation): array => [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'permissions' => $invitation->permissions,
                    'status' => $invitation->status,
                    'expires_at' => $invitation->expires_at->toIso8601ZuluString(),
                ]),
        ]]);
    }

    /**
     * Invite une adresse, qu'elle possede ou non un compte.
     */
    public function invite(InviteMemberRequest $request, Event $event, #[CurrentUser] User $user, InviteMember $invite): JsonResponse
    {
        $invitation = $invite->handle($event, $request->string('email')->toString(), $request->permissions(), $user);

        return response()->json(['data' => ['id' => $invitation->id]], 201);
    }

    /**
     * Annule une invitation en attente.
     */
    public function cancel(Event $event, MemberInvitation $memberInvitation): Response
    {
        $memberInvitation->delete();

        return response()->noContent();
    }

    /**
     * Modifie les permissions d'un co-organisateur.
     *
     * @throws ConflictHttpException l'organisateur principal a toujours tous les droits
     */
    public function update(PermissionsRequest $request, Event $event, EventMember $member, #[CurrentUser] User $user, AuditLogger $audit): Response
    {
        if ($member->role === EventRole::Owner) {
            throw new ConflictHttpException(__('event.owner_has_all_permissions'));
        }
        $member->update(['permissions' => $request->permissions()]);
        $audit->record(AuditAction::MemberUpdated, $user, $member, ['permissions' => $member->permissions], $event->id);

        return response()->noContent();
    }

    /**
     * Retire un co-organisateur.
     */
    public function destroy(Event $event, EventMember $member, #[CurrentUser] User $user, RemoveMember $remove): Response
    {
        $remove->handle($event, $member, $user);

        return response()->noContent();
    }

    /**
     * Quitte l'organisation.
     */
    public function leave(Event $event, #[CurrentUser] User $user, RemoveMember $remove): Response
    {
        $remove->handle($event, $event->members()->where('user_id', $user->id)->sole(), $user);

        return response()->noContent();
    }
}
