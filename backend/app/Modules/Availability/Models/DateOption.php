<?php

declare(strict_types=1);

namespace App\Modules\Availability\Models;

use App\Modules\Event\Models\Event;
use Carbon\CarbonImmutable;
use Database\Factories\DateOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Date candidate, en jours entiers dans le calendrier du lieu.
 *
 * @property string $id
 * @property string $event_id
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property-read Collection<int, DateAnswer> $answers
 */
#[Fillable(['starts_on', 'ends_on'])]
#[UseFactory(DateOptionFactory::class)]
class DateOption extends Model
{
    /** @use HasFactory<DateOptionFactory> */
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
     * Reponses recues.
     *
     * @return HasMany<DateAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(DateAnswer::class);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date'];
    }
}
