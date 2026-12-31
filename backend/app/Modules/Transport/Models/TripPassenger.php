<?php

declare(strict_types=1);

namespace App\Modules\Transport\Models;

use App\Modules\Participant\Models\Participant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Place d'un participant dans un vehicule.
 *
 * @property string $event_id
 * @property string $trip_id
 * @property string $participant_id
 * @property-read Participant $participant
 */
#[Fillable(['event_id', 'trip_id', 'participant_id'])]
class TripPassenger extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    /**
     * Passager.
     *
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }
}
