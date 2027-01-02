<?php

declare(strict_types=1);

namespace App\Modules\Event\Models;

use App\Modules\Accommodation\Models\Accommodation;
use App\Modules\Activity\Models\Activity;
use App\Modules\Availability\Models\DateOption;
use App\Modules\Contact\Models\Contact;
use App\Modules\Event\Enums\EventRole;
use App\Modules\Finance\Models\BudgetLine;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Transfer;
use App\Modules\Gallery\Models\Photo;
use App\Modules\Participant\Models\JoinLink;
use App\Modules\Participant\Models\JoinRequest;
use App\Modules\Participant\Models\Participant;
use App\Modules\Planning\Models\ScheduleItem;
use App\Modules\Poll\Models\Poll;
use App\Modules\Task\Models\Task;
use App\Modules\Transport\Models\Trip;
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
 * @property CarbonImmutable|null $retention_until prolongation de la conservation
 * @property CarbonImmutable|null $purge_notified_at organisateur averti de la suppression a venir
 * @property CarbonImmutable $updated_at
 * @property bool $reminders_enabled rappels par email aux participants
 * @property string|null $treasurer_id participant qui tient la cagnotte
 * @property CarbonImmutable|null $accounts_closed_at
 */
#[Fillable(['name', 'description', 'location', 'practical_info', 'starts_at', 'ends_at', 'timezone', 'treasurer_id', 'accounts_closed_at', 'reminders_enabled', 'retention_until', 'purge_notified_at'])]
#[UseFactory(EventFactory::class)]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    /** Delai entre l'email d'avertissement et la suppression automatique, en jours. */
    public const PURGE_NOTICE_DAYS = 30;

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
     * Invitations a co-organiser.
     *
     * @return HasMany<MemberInvitation, $this>
     */
    public function memberInvitations(): HasMany
    {
        return $this->hasMany(MemberInvitation::class);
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
     * Taches de preparation.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Sondages.
     *
     * @return HasMany<Poll, $this>
     */
    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }

    /**
     * Logements.
     *
     * @return HasMany<Accommodation, $this>
     */
    public function accommodations(): HasMany
    {
        return $this->hasMany(Accommodation::class);
    }

    /**
     * Trajets.
     *
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * Dates candidates.
     *
     * @return HasMany<DateOption, $this>
     */
    public function dateOptions(): HasMany
    {
        return $this->hasMany(DateOption::class);
    }

    /**
     * Contacts utiles.
     *
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * Photos.
     *
     * @return HasMany<Photo, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    /**
     * Liens de groupe.
     *
     * @return HasMany<JoinLink, $this>
     */
    public function joinLinks(): HasMany
    {
        return $this->hasMany(JoinLink::class);
    }

    /**
     * Demandes de participation en attente.
     *
     * @return HasMany<JoinRequest, $this>
     */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    /**
     * Depenses.
     *
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Budget previsionnel.
     *
     * @return HasMany<BudgetLine, $this>
     */
    public function budgetLines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }

    /**
     * Versements entre participants.
     *
     * @return HasMany<Transfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    /**
     * Appartenance d'un utilisateur, ou null s'il n'est pas membre.
     */
    public function memberFor(User $user): ?EventMember
    {
        $this->loadMissing('members');

        return $this->members->firstWhere('user_id', $user->id);
    }

    /**
     * Role d'un utilisateur, ou null s'il n'est pas membre.
     */
    public function roleOf(User $user): ?EventRole
    {
        return $this->memberFor($user)?->role;
    }

    /**
     * Date de suppression automatique, ou null si elle est desactivee.
     *
     * Sans date d'evenement, le delai court depuis la derniere modification.
     */
    public function retainedUntil(): ?CarbonImmutable
    {
        $days = config()->integer('evg.event_retention_days');

        if ($days <= 0) {
            return null;
        }
        $due = ($this->ends_at ?? $this->starts_at ?? $this->updated_at)->addDays($days);
        $afterNotice = ($this->purge_notified_at ?? now()->toImmutable())->addDays(self::PURGE_NOTICE_DAYS);

        return $due->max($this->retention_until ?? $due)->max($afterNotice);
    }

    /**
     * Limite la requete aux evenements dont la duree de conservation est depassee a cet instant.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function retentionEndedAt(Builder $query, CarbonImmutable $instant): void
    {
        // GREATEST ignore les valeurs nulles.
        $query->whereRaw(
            'GREATEST(COALESCE(ends_at, starts_at, updated_at) + make_interval(days => ?), retention_until) <= ?',
            [config()->integer('evg.event_retention_days'), $instant],
        );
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
            'accounts_closed_at' => 'immutable_datetime',
            'reminders_enabled' => 'boolean',
            'retention_until' => 'immutable_datetime',
            'purge_notified_at' => 'immutable_datetime',
        ];
    }
}
