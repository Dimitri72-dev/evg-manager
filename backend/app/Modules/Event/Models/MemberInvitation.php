<?php

declare(strict_types=1);

namespace App\Modules\Event\Models;

use App\Modules\Participant\Enums\InvitationStatus;
use App\Modules\User\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invitation a co-organiser un evenement, adressee a une adresse email.
 *
 * Elle ne contient aucun jeton : seul le compte qui a confirme cette adresse peut l'accepter.
 *
 * @property string $id
 * @property string $event_id
 * @property string $email en minuscules, comme celle des comptes
 * @property list<string> $permissions
 * @property InvitationStatus $status
 * @property CarbonImmutable $expires_at
 * @property-read Event $event
 */
#[Fillable(['email', 'permissions', 'status', 'expires_at'])]
class MemberInvitation extends Model
{
    use HasUuids, MassPrunable;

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
     * Invitations expirees, a supprimer.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('expires_at', '<=', now());
    }

    /**
     * Limite la requete aux invitations que ce compte peut accepter.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acceptableBy(Builder $query, User $user): void
    {
        $query->where('email', $user->email)->where('expires_at', '>', now());

        // Une adresse non confirmee ne prouve rien.
        if ($user->email_verified_at === null) {
            $query->whereRaw('false');
        }
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['permissions' => 'array', 'status' => InvitationStatus::class, 'expires_at' => 'immutable_datetime'];
    }
}
