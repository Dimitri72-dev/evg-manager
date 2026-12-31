<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use App\Modules\Participant\Enums\ParticipantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ajout (POST) ou modification partielle (PATCH) d'un participant par un organisateur.
 */
final class ParticipantRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'display_name' => [$this->isMethod('POST') ? 'required' : 'filled', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['filled', Rule::enum(ParticipantStatus::class)],
            'is_honoree' => ['filled', 'boolean'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
