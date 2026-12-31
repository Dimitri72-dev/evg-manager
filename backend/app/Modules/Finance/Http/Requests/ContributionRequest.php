<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Declaration d'une cotisation recue par le tresorier.
 */
final class ContributionRequest extends FormRequest
{
    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'participant_id' => ['required', 'string', Rule::in($event->participants()->pluck('id'))],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.ExpenseRequest::MAX_CENTS],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
        ];
    }
}
