<?php

declare(strict_types=1);

namespace App\Modules\Activity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Nouvel ordre des activites.
 */
final class OrderActivitiesRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'list', 'max:200'],
            'ids.*' => ['required', 'uuid', 'distinct'],
        ];
    }

    /**
     * Identifiants, dans l'ordre voulu.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        /** @var list<string> */
        return $this->validated('ids');
    }
}
