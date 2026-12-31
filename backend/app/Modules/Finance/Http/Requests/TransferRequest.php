<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Declaration d'un remboursement deja effectue.
 */
final class TransferRequest extends FormRequest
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
        $participant = Rule::in($event->participants()->pluck('id'));

        return [
            'from_participant_id' => ['required', 'string', $participant],
            'to_participant_id' => ['required', 'string', 'different:from_participant_id', $participant],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.ExpenseRequest::MAX_CENTS],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }
}
