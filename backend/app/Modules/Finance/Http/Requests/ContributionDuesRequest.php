<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cotisations attendues ; seuls les participants cites sont modifies.
 */
final class ContributionDuesRequest extends FormRequest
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
            'dues' => ['required', 'list', 'max:500'],
            'dues.*.participant_id' => ['required', 'string', 'distinct', Rule::in($event->participants()->pluck('id'))],
            'dues.*.amount_cents' => ['required', 'integer', 'min:0', 'max:'.ExpenseRequest::MAX_CENTS],
        ];
    }

    /**
     * Montant attendu de chaque participant, en centimes.
     *
     * @return array<string, int>
     */
    public function dues(): array
    {
        /** @var list<array{participant_id: string, amount_cents: int|string}> $dues */
        $dues = $this->validated('dues');

        return array_map(intval(...), array_column($dues, 'amount_cents', 'participant_id'));
    }
}
