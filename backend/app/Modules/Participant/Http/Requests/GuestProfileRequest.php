<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Coordonnees et remarques saisies par le participant lui-meme.
 */
final class GuestProfileRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'accepts_reminders' => ['sometimes', 'boolean'],
            'guest_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
