<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chambre d'un logement.
 *
 * @property string $id
 * @property string $accommodation_id
 * @property string $name
 * @property int $beds nombre de personnes qui peuvent y dormir
 * @property-read Collection<int, RoomAssignment> $assignments
 */
#[Fillable(['name', 'beds'])]
class Room extends Model
{
    use HasUuids;

    /**
     * Occupants.
     *
     * @return HasMany<RoomAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(RoomAssignment::class);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['beds' => 'integer'];
    }
}
