<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Chambre complete, avec tous ses occupants.
 */
final class RoomRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'beds' => ['required', 'integer', 'min:1', 'max:100'],
            'participant_ids' => ['present', 'list', 'max:100'],
            'participant_ids.*' => ['required', 'uuid', 'distinct'],
        ];
    }

    /**
     * Occupants.
     *
     * @return list<string>
     */
    public function participantIds(): array
    {
        /** @var list<string> */
        return $this->validated('participant_ids');
    }
}
