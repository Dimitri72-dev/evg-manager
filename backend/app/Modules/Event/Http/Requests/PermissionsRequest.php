<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests;

use App\Modules\Event\Enums\EventPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Permissions d'un co-organisateur ; une liste vide limite a la consultation.
 */
class PermissionsRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'list', 'max:'.count(EventPermission::cases())],
            'permissions.*' => ['required', 'distinct', Rule::enum(EventPermission::class)],
        ];
    }

    /**
     * Permissions validees.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        /** @var list<string> */
        return $this->validated('permissions');
    }
}
