<?php

declare(strict_types=1);

namespace App\Modules\Participant\Models;

use App\Modules\Event\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lien de groupe : permet de demander a participer, sans donner acces a l'evenement.
 *
 * @property string $id
 * @property string $event_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $revoked_at
 * @property int $uses_count
 * @property CarbonImmutable $created_at
 * @property-read Event $event
 */
#[Fillable(['token_hash', 'expires_at', 'revoked_at'])]
#[Hidden(['token_hash'])]
class JoinLink extends Model
{
    use HasUuids, MassPrunable;

    /** Demandes acceptees par lien : borne les abus si le lien circule trop loin. */
    public const MAX_USES = 100;

    /** @var array<string, mixed> */
    protected $attributes = ['uses_count' => 0];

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
     * Liens expires, a supprimer.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('expires_at', '<=', now());
    }

    /**
     * Limite la requete aux liens ni revoques, ni expires, ni epuises.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usable(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', now())->where('uses_count', '<', self::MAX_USES);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime', 'uses_count' => 'integer'];
    }
}
