<?php

declare(strict_types=1);

namespace App\Modules\Transport\Models;

use App\Modules\Event\Models\Event;
use App\Modules\Participant\Models\Participant;
use App\Shared\Visibility\Visibility;
use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vehicule sur un trajet. Un aller-retour compte pour deux trajets.
 *
 * @property string $id
 * @property string $event_id
 * @property string|null $driver_id
 * @property string $label
 * @property int $seats places pour les passagers, conducteur non compris
 * @property CarbonImmutable|null $departs_at
 * @property string|null $departure_address
 * @property string|null $arrival_address
 * @property string|null $meeting_point
 * @property float|null $latitude
 * @property float|null $longitude
 * @property Visibility $visibility
 * @property-read Participant|null $driver
 * @property-read Collection<int, TripPassenger> $passengers
 */
#[Fillable(['driver_id', 'label', 'seats', 'departs_at', 'departure_address', 'arrival_address', 'meeting_point', 'latitude', 'longitude', 'visibility'])]
#[UseFactory(TripFactory::class)]
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory, HasUuids;

    /**
     * Evenement concerne.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Conducteur, s'il est connu.
     *
     * @return BelongsTo<Participant, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * Passagers inscrits.
     *
     * @return HasMany<TripPassenger, $this>
     */
    public function passengers(): HasMany
    {
        return $this->hasMany(TripPassenger::class);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['seats' => 'integer', 'departs_at' => 'immutable_datetime', 'latitude' => 'float',
            'longitude' => 'float',
            'visibility' => Visibility::class];
    }
}
