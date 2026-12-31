<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use App\Modules\User\Http\Requests\RequiresSession;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Demande de participation deposee par un visiteur.
 */
final class JoinRequestRequest extends FormRequest
{
    use RequiresSession;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:100'],
            'display_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ];
    }
}
