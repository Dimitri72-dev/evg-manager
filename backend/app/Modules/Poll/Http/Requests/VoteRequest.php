<?php

declare(strict_types=1);

namespace App\Modules\Poll\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Vote complet d'un participant ; une liste vide le retire.
 */
final class VoteRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'option_ids' => ['present', 'list', 'max:20'],
            'option_ids.*' => ['required', 'uuid', 'distinct'],
        ];
    }

    /**
     * Choix retenus.
     *
     * @return list<string>
     */
    public function optionIds(): array
    {
        /** @var list<string> */
        return $this->validated('option_ids');
    }
}
