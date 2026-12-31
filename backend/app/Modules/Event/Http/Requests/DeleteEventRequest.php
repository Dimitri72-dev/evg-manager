<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests;

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Suppression d'un evenement, confirmee par la saisie de son nom.
 */
final class DeleteEventRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return ['name' => ['required', 'string', Rule::in([$event->name])]];
    }

    /**
     * Messages d'erreur.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.in' => __('event.name_mismatch')];
    }
}
