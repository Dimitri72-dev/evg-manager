<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Actions\SendInvitations;
use App\Modules\Participant\Http\Requests\SendInvitationsRequest;
use App\Modules\User\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/**
 * Invitations par email.
 */
final class InvitationController
{
    /**
     * Demande l'envoi ; son resultat se lit ensuite sur chaque participant.
     */
    public function store(SendInvitationsRequest $request, Event $event, #[CurrentUser] User $user, SendInvitations $send): Response
    {
        $send->handle($event, $request->participantIds(), $user);

        return response()->noContent(202);
    }
}
