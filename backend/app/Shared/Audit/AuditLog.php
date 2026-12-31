<?php

declare(strict_types=1);

namespace App\Shared\Audit;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Entree du journal d'audit : ajout seul, puis purge apres la duree de conservation.
 *
 * @property string $id
 * @property string|null $user_id
 * @property string|null $event_id
 * @property AuditAction $action
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property array<string, mixed>|null $metadata
 * @property string|null $ip
 * @property CarbonImmutable $created_at
 */
#[Fillable(['user_id', 'event_id', 'action', 'subject_type', 'subject_id', 'metadata', 'ip'])]
class AuditLog extends Model
{
    use HasUuids, MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Entrees ayant depasse la duree de conservation.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(config()->integer('evg.audit_retention_days')));
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
