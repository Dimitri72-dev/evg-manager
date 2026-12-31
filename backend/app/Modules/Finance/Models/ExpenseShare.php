<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Part d'un participant dans une depense.
 *
 * @property string $id
 * @property string $event_id
 * @property string $expense_id
 * @property string $participant_id
 * @property int $amount_cents
 */
#[Fillable(['event_id', 'participant_id', 'amount_cents'])]
class ExpenseShare extends Model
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
        return ['amount_cents' => 'integer'];
    }
}
