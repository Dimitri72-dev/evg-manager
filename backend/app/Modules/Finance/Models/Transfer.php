<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\TransferKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Versement declare entre deux participants. L'application n'effectue aucun paiement.
 *
 * @property string $id
 * @property string $event_id
 * @property string $from_participant_id
 * @property string $to_participant_id
 * @property int $amount_cents
 * @property TransferKind $kind
 * @property CarbonImmutable $paid_on
 * @property string|null $note
 */
#[Fillable(['from_participant_id', 'to_participant_id', 'amount_cents', 'kind', 'paid_on', 'note'])]
class Transfer extends Model
{
    use HasUuids;

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'kind' => TransferKind::class,
            'paid_on' => 'immutable_date',
        ];
    }
}
