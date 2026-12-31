<?php

declare(strict_types=1);

namespace App\Modules\Participant\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Demande de participation en attente, deposee par un lien de groupe. L'adresse n'est pas verifiee.
 *
 * @property string $id
 * @property string $event_id
 * @property string $display_name
 * @property string $email en minuscules
 * @property CarbonImmutable $created_at
 */
#[Fillable(['event_id', 'display_name', 'email'])]
class JoinRequest extends Model
{
    use HasUuids, MassPrunable;

    private const RETENTION_DAYS = 90;

    /**
     * Demandes restees sans reponse, a supprimer.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<=', now()->subDays(self::RETENTION_DAYS));
    }
}
