<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Models;

use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Carbon\CarbonImmutable;
use Database\Factories\AccommodationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Logement d'un evenement.
 *
 * @property string $id
 * @property string $event_id
 * @property string $name
 * @property string|null $address
 * @property string|null $description
 * @property int|null $price_cents reserve aux organisateurs
 * @property CarbonImmutable|null $check_in_at
 * @property CarbonImmutable|null $check_out_at
 * @property int|null $capacity couchages du logement ; les chambres ne peuvent pas en totaliser davantage
 * @property string|null $owner_contact reserve aux organisateurs
 * @property string|null $booking_notes reservees aux organisateurs
 * @property string|null $access_info reservees aux participants confirmes
 * @property float|null $latitude
 * @property float|null $longitude
 * @property Visibility $visibility
 * @property-read Collection<int, Room> $rooms
 */
#[Fillable([
    'name', 'address', 'description', 'price_cents', 'check_in_at', 'check_out_at', 'capacity', 'owner_contact',
    'booking_notes', 'access_info', 'latitude', 'longitude', 'visibility',
])]
#[UseFactory(AccommodationFactory::class)]
class Accommodation extends Model
{
    /** @use HasFactory<AccommodationFactory> */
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
     * Chambres, dans l'ordre d'ajout.
     *
     * @return HasMany<Room, $this>
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'check_in_at' => 'immutable_datetime',
            'check_out_at' => 'immutable_datetime',
            'capacity' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'visibility' => Visibility::class,
        ];
    }
}
