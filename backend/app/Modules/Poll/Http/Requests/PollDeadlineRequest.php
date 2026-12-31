<?php

declare(strict_types=1);

namespace App\Modules\Poll\Http\Requests;

use App\Shared\Http\LocalTime;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Nouvelle date limite ; null laisse le sondage ouvert.
 */
final class PollDeadlineRequest extends FormRequest
{
    use ReadsDeadline;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['closes_at' => ['present', 'nullable', ...LocalTime::RULES]];
    }
}
