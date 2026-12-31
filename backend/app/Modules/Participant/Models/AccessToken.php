<?php

declare(strict_types=1);

namespace App\Modules\Participant\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lien prive donnant acces a l'espace d'un participant.
 *
 * @property string $id
 * @property string $event_id
 * @property string $participant_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $last_used_at
 * @property CarbonImmutable $created_at
 * @property-read Participant $participant
 */
#[Fillable(['event_id', 'token_hash', 'expires_at', 'revoked_at', 'last_used_at'])]
#[Hidden(['token_hash'])]
class AccessToken extends Model
{
    use HasUuids;

    /**
     * Empreinte sous laquelle un jeton est stocke.
     */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Participant concerne.
     *
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * Limite la requete aux liens ni revoques ni expires.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usable(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
            'last_used_at' => 'immutable_datetime',
        ];
    }
}
