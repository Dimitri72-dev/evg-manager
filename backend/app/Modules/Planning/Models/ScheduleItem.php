<?php

declare(strict_types=1);

namespace App\Modules\Planning\Models;

use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Carbon\CarbonImmutable;
use Database\Factories\ScheduleItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Etape du planning, liee ou non a une activite.
 *
 * @property string $id
 * @property string $event_id
 * @property string|null $activity_id
 * @property string|null $title a defaut, le nom de l'activite
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property int|null $travel_minutes trajet avant l'etape
 * @property string|null $address a defaut, l'adresse de l'activite
 * @property string|null $notes
 * @property Visibility $visibility
 * @property-read Activity|null $activity
 */
#[Fillable(['activity_id', 'title', 'starts_at', 'ends_at', 'travel_minutes', 'address', 'notes', 'visibility'])]
#[UseFactory(ScheduleItemFactory::class)]
class ScheduleItem extends Model
{
    /** @use HasFactory<ScheduleItemFactory> */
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
     * Activite associee.
     *
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * Intitule affiche.
     */
    public function label(): string
    {
        return $this->title ?? $this->activity->name ?? '';
    }

    /**
     * Lieu affiche.
     */
    public function place(): ?string
    {
        return $this->address ?? $this->activity?->address;
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'travel_minutes' => 'integer',
            'visibility' => Visibility::class,
        ];
    }
}
