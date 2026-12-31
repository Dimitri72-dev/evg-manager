<?php

declare(strict_types=1);

namespace App\Modules\Event\Models;

use App\Modules\Activity\Models\Activity;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\User\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Evenement organise (EVG).
 *
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property string|null $location
 * @property string|null $practical_info
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string $timezone
 * @property string $currency
 */
#[Fillable(['name', 'description', 'location', 'practical_info', 'starts_at', 'ends_at', 'timezone'])]
#[UseFactory(EventFactory::class)]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    /**
     * Membres de l'organisation.
     *
     * @return HasMany<EventMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(EventMember::class);
    }

    /**
     * Participants, avec ou sans compte.
     *
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /**
     * Catalogue d'activites.
     *
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Etapes du planning.
     *
     * @return HasMany<ScheduleItem, $this>
     */
    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    /**
     * Role d'un utilisateur, ou null s'il n'est pas membre.
     */
    public function roleOf(User $user): ?EventRole
    {
        $this->loadMissing('members');

        return $this->members->firstWhere('user_id', $user->id)?->role;
    }

    /**
     * Limite la requete aux evenements dont l'utilisateur est membre.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function organizedBy(Builder $query, User $user): void
    {
        $query->whereHas('members', fn (Builder $members) => $members->where('user_id', $user->id));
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
        ];
    }
}
