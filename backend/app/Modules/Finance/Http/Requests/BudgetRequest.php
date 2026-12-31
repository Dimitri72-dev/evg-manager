<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\Enums\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Remplacement du budget previsionnel ; une categorie absente n'a pas de prevision.
 */
final class BudgetRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'lines' => ['present', 'list', 'max:'.count(ExpenseCategory::cases())],
            'lines.*.category' => ['required', 'distinct', Rule::enum(ExpenseCategory::class)],
            'lines.*.amount_cents' => ['required', 'integer', 'min:1', 'max:'.ExpenseRequest::MAX_CENTS],
        ];
    }

    /**
     * Lignes validees.
     *
     * @return list<array{category: string, amount_cents: int}>
     */
    public function lines(): array
    {
        /** @var list<array{category: string, amount_cents: int}> */
        return $this->validated('lines');
    }
}
