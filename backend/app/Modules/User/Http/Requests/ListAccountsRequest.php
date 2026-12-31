<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Recherche dans la liste des comptes.
 */
final class ListAccountsRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:255']];
    }
}
