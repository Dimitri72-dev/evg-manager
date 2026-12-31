<?php

declare(strict_types=1);

namespace App\Modules\Availability\Models;

use App\Modules\Availability\Enums\Answer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Reponse d'un participant a une date candidate.
 *
 * @property string $event_id
 * @property string $date_option_id
 * @property string $participant_id
 * @property Answer $answer
 */
#[Fillable(['event_id', 'date_option_id', 'participant_id', 'answer'])]
class DateAnswer extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['answer' => Answer::class];
    }
}
