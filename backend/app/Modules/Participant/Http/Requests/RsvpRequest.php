<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use App\Modules\Participant\Enums\ParticipantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reponse du participant a l'invitation.
 */
final class RsvpRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(ParticipantStatus::class)->except(ParticipantStatus::Invited)]];
    }
}
