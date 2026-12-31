<?php

declare(strict_types=1);

namespace App\Modules\Event\Models;

use App\Modules\Event\Enums\EventPermission;
use App\Modules\Event\Enums\EventRole;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Appartenance d'un utilisateur a l'organisation d'un evenement.
 *
 * @property string $id
 * @property string $event_id
 * @property string $user_id
 * @property EventRole $role
 * @property list<string> $permissions valeurs d'EventPermission ; vide pour l'organisateur principal
 * @property-read User $user
 */
#[Fillable(['user_id', 'role', 'permissions'])]
class EventMember extends Model
{
    use HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = ['permissions' => '[]'];

    /**
     * Compte de ce membre.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Indique si ce membre possede ce droit.
     */
    public function allows(EventPermission $permission): bool
    {
        return $this->role === EventRole::Owner || in_array($permission->value, $this->permissions, true);
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => EventRole::class, 'permissions' => 'array'];
    }
}
