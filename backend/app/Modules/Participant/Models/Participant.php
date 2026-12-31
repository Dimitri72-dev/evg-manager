<?php

declare(strict_types=1);

namespace App\Modules\Participant\Models;

use App\Modules\Participant\Enums\ParticipantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Personne prenant part a un evenement, avec ou sans compte.
 *
 * @property string $id
 * @property string $event_id
 * @property string|null $user_id
 * @property string $display_name
 * @property ParticipantStatus $status
 * @property bool $is_honoree futur marie
 */
#[Fillable(['event_id', 'user_id', 'display_name', 'status', 'is_honoree'])]
class Participant extends Model
{
    use HasUuids;

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ParticipantStatus::class,
            'is_honoree' => 'boolean',
        ];
    }
}
