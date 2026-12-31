<?php

declare(strict_types=1);

namespace App\Modules\Poll\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Choix d'un sondage.
 *
 * @property string $id
 * @property string $poll_id
 * @property string $label
 * @property int $position
 * @property int|null $final_votes_count total fige d'un sondage anonyme
 */
#[Fillable(['label', 'position', 'final_votes_count'])]
class PollOption extends Model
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
        return ['position' => 'integer', 'final_votes_count' => 'integer'];
    }
}
