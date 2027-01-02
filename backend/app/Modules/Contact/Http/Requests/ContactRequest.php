<?php

declare(strict_types=1);

namespace App\Modules\Contact\Http\Requests;

use App\Shared\Visibility\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou remplacement (PUT) d'un contact.
 */
final class ContactRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            // Le numero devient un lien "tel:" : chiffres et separateurs usuels seulement.
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 ().\-]+$/D'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            // Au remplacement, une visibilite oubliee ne doit pas devoiler une surprise.
            'visibility' => [$this->isMethod('POST') ? 'filled' : 'required', Rule::enum(Visibility::class)],
        ];
    }

    /**
     * Messages propres a ce formulaire.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required_without' => __('contact.unreachable'),
            'phone.regex' => __('contact.invalid_phone'),
        ];
    }

    /**
     * Fiche complete : un champ absent est vide.
     *
     * @return array<string, mixed>
     */
    public function contactData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [...array_fill_keys(array_keys($this->rules()), null), 'visibility' => Visibility::Participants, ...$data];
    }
}
