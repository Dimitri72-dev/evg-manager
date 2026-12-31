<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Suppression de son propre compte, confirmee par le mot de passe.
 */
final class DeleteAccountRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password:web'],
        ];
    }
}
