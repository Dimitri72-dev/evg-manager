<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reglage des rappels d'un evenement.
 */
final class ReminderSettingsRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['enabled' => ['required', 'boolean']];
    }
}
