<?php

declare(strict_types=1);

namespace App\Modules\Participant\Http\Requests;

use App\Modules\Participant\Models\Participant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation d'un lien prive. Pour le futur marie, l'accord explicite de l'organisateur est exige.
 */
final class CreateAccessLinkRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Participant $participant */
        $participant = $this->route('participant');

        return ['confirm_honoree' => [Rule::when($participant->is_honoree, ['required', 'accepted'])]];
    }

    /**
     * Messages d'erreur.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['confirm_honoree.*' => __('participant.confirm_honoree')];
    }
}
