<?php

declare(strict_types=1);

namespace App\Modules\Poll\Models;

use App\Modules\Participant\Models\Participant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Choix d'un participant. Pour un sondage anonyme, ne doit jamais etre expose, meme a lui.
 *
 * @property string $event_id
 * @property string $poll_id
 * @property string $poll_option_id
 * @property string $participant_id
 * @property-read Participant $participant
 */
#[Fillable(['event_id', 'poll_id', 'poll_option_id', 'participant_id'])]
class PollVote extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    /**
     * Votant.
     *
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }
}
