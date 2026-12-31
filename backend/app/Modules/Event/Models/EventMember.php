<?php

declare(strict_types=1);

namespace App\Modules\Event\Models;

use App\Modules\Event\Enums\EventRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Appartenance d'un utilisateur a l'organisation d'un evenement.
 *
 * @property string $id
 * @property string $event_id
 * @property string $user_id
 * @property EventRole $role
 */
#[Fillable(['user_id', 'role'])]
class EventMember extends Model
{
    use HasUuids;

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => EventRole::class];
    }
}
