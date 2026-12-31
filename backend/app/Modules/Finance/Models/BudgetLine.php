<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\ExpenseCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Montant prevu pour une categorie de depenses.
 *
 * @property string $id
 * @property string $event_id
 * @property ExpenseCategory $category
 * @property int $amount_cents
 */
#[Fillable(['category', 'amount_cents'])]
class BudgetLine extends Model
{
    use HasUuids;

    public $timestamps = false;

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['category' => ExpenseCategory::class, 'amount_cents' => 'integer'];
    }
}
