<?php

declare(strict_types=1);

namespace App\Modules\Accommodation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Place d'un participant dans une chambre.
 *
 * @property string $event_id
 * @property string $accommodation_id
 * @property string $room_id
 * @property string $participant_id
 */
#[Fillable(['event_id', 'accommodation_id', 'room_id', 'participant_id'])]
class RoomAssignment extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;
}
