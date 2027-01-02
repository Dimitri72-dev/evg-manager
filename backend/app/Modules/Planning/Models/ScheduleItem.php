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
 * @property float|null $latitude
 * @property float|null $longitude
 * @property Visibility $visibility
 * @property-read Activity|null $activity
 */
#[Fillable(['activity_id', 'title', 'starts_at', 'ends_at', 'travel_minutes', 'address', 'notes', 'latitude', 'longitude', 'visibility'])]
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
     * Repere affiche. Celui de l'activite ne vaut que si l'etape a lieu a la meme adresse.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function pin(): ?array
    {
        $source = $this->latitude === null && $this->address === null ? $this->activity : $this;

        return $source?->latitude === null || $source->longitude === null
            ? null
            : ['latitude' => $source->latitude, 'longitude' => $source->longitude];
    }

    /**
     * Horaires a l'heure du lieu ; le jour de fin est precise s'il differe.
     */
    public function slotText(string $timezone): string
    {
        $start = $this->starts_at->setTimezone($timezone);
        $end = $this->ends_at?->setTimezone($timezone);

        return match (true) {
            $end === null => $start->format('H:i'),
            $end->isSameDay($start) => $start->format('H:i').' – '.$end->format('H:i'),
            default => $start->format('H:i').' – '.$end->isoFormat('ddd HH:mm'),
        };
    }

    /**
     * Duree du trajet et heure de depart, s'il y en a un.
     */
    public function travelText(string $timezone): ?string
    {
        return $this->travel_minutes
            ? (string) __('planning.export.travel', [
                'count' => $this->travel_minutes,
                'time' => $this->starts_at->subMinutes($this->travel_minutes)->setTimezone($timezone)->format('H:i'),
            ])
            : null;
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
            'latitude' => 'float',
            'longitude' => 'float',
            'visibility' => Visibility::class,
        ];
    }
}
