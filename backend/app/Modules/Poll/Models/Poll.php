<?php

declare(strict_types=1);

namespace App\Modules\Poll\Models;

use App\Modules\Event\Models\Event;
use App\Shared\Visibility\Visibility;
use Carbon\CarbonImmutable;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sondage aupres des participants ou des organisateurs.
 *
 * @property string $id
 * @property string $event_id
 * @property string $question
 * @property bool $is_multiple
 * @property bool $is_anonymous
 * @property Visibility $visibility qui peut voir le sondage et y repondre
 * @property CarbonImmutable|null $closes_at
 * @property int|null $final_voters_count sondage anonyme depouille : ses votes n'existent plus
 * @property-read Collection<int, PollOption> $options
 * @property-read Collection<int, PollVote> $votes
 */
#[Fillable(['question', 'is_multiple', 'is_anonymous', 'visibility', 'closes_at', 'final_voters_count'])]
#[UseFactory(PollFactory::class)]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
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
     * Choix proposes, dans l'ordre.
     *
     * @return HasMany<PollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position');
    }

    /**
     * Votes exprimes.
     *
     * @return HasMany<PollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /**
     * Indique si le vote est termine.
     */
    public function isClosed(): bool
    {
        return $this->closes_at !== null && $this->closes_at->lessThanOrEqualTo(now());
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_multiple' => 'boolean',
            'is_anonymous' => 'boolean',
            'visibility' => Visibility::class,
            'closes_at' => 'immutable_datetime',
            'final_voters_count' => 'integer',
        ];
    }
}
