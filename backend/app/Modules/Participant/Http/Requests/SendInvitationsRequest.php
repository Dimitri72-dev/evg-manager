<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Envoi d'invitations par email a une liste de participants.
 */
final class SendInvitationsRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'participant_ids' => ['required', 'list', 'max:100'],
            'participant_ids.*' => ['required', 'uuid', 'distinct'],
        ];
    }

    /**
     * Identifiants demandes.
     *
     * @return list<string>
     */
    public function participantIds(): array
    {
        /** @var list<string> */
        return $this->validated('participant_ids');
    }
}
