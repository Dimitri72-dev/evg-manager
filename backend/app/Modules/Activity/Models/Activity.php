<?php

declare(strict_types=1);

namespace App\Modules\Activity\Models;

use App\Modules\Activity\Enums\BookingStatus;
use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Activite du catalogue d'un evenement. Ses horaires sont dans le planning.
 *
 * @property string $id
 * @property string $event_id
 * @property string $name
 * @property string|null $description
 * @property int|null $duration_minutes
 * @property string|null $address
 * @property int|null $price_per_person_cents
 * @property int|null $price_total_cents
 * @property int|null $min_participants
 * @property int|null $max_participants
 * @property string|null $contact reserve aux organisateurs
 * @property string|null $website
 * @property BookingStatus $booking_status
 * @property string|null $booking_notes reservees aux organisateurs
 * @property float|null $latitude
 * @property float|null $longitude
 * @property Visibility $visibility
 * @property int $position
 */
#[Fillable([
    'name', 'description', 'duration_minutes', 'address', 'price_per_person_cents', 'price_total_cents', 'min_participants',
    'max_participants', 'contact', 'website', 'booking_status', 'booking_notes', 'latitude', 'longitude', 'visibility', 'position',
])]
#[UseFactory(ActivityFactory::class)]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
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
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'price_per_person_cents' => 'integer',
            'price_total_cents' => 'integer',
            'min_participants' => 'integer',
            'max_participants' => 'integer',
            'booking_status' => BookingStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'visibility' => Visibility::class,
        ];
    }
}
