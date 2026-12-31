<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use App\Modules\User\Http\Requests\RequiresSession;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ouverture de l'espace participant a partir du jeton du lien.
 */
final class OpenGuestAccessRequest extends FormRequest
{
    use RequiresSession;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'max:100']];
    }
}
