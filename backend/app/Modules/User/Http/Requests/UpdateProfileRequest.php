<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Modification de son propre compte.
 */
final class UpdateProfileRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'password' => ['sometimes', 'required', 'string', Password::defaults()],
            'current_password' => ['required_with:password', 'string', 'current_password:web'],
        ];
    }
}
