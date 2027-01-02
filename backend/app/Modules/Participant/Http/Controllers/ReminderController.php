<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Http\Requests\ReminderSettingsRequest;
use App\Modules\Participant\Models\Participant;
use App\Shared\Mail\UnsubscribeToken;
use Illuminate\Http\Response;

/**
 * Rappels par email : reglage de l'organisateur et desinscription du destinataire.
 */
final class ReminderController
{
    /**
     * Active ou arrete les rappels de l'evenement.
     */
    public function update(ReminderSettingsRequest $request, Event $event): Response
    {
        $event->update(['reminders_enabled' => $request->boolean('enabled')]);

        return response()->noContent();
    }

    /**
     * Desinscrit un destinataire. Sans connexion, et sans dire si la fiche existe encore.
     */
    public function unsubscribe(string $token): Response
    {
        $id = UnsubscribeToken::read($token) ?? abort(404);
        Participant::whereKey($id)->update(['accepts_reminders' => false]);

        return response()->noContent();
    }
}
