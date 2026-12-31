<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Enums\ExpenseCategory;
use App\Modules\Finance\Enums\SplitMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou remplacement (PUT) d'une depense.
 */
final class ExpenseRequest extends FormRequest
{
    public const MAX_CENTS = 100_000_000;

    /**
     * Regles de validation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        // Chargee une fois : toute personne citee doit appartenir a l'evenement.
        $participant = Rule::in($event->participants()->pluck('id'));

        return [
            'label' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.self::MAX_CENTS],
            'spent_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'paid_by_id' => ['required', 'string', $participant],
            'description' => ['nullable', 'string', 'max:2000'],
            'split_mode' => ['required', Rule::enum(SplitMode::class)],
            'participant_ids' => ['exclude_unless:split_mode,selected', 'required', 'list', 'max:500'],
            'participant_ids.*' => ['exclude_unless:split_mode,selected', 'required', 'string', 'distinct', $participant],
            'shares' => ['exclude_unless:split_mode,custom', 'required', 'list', 'max:500'],
            'shares.*.participant_id' => ['exclude_unless:split_mode,custom', 'required', 'string', 'distinct', $participant],
            'shares.*.amount_cents' => ['exclude_unless:split_mode,custom', 'required', 'integer', 'min:0', 'max:'.self::MAX_CENTS],
        ];
    }

    /**
     * Champs de la depense, sans sa repartition.
     *
     * @return array<string, mixed>
     */
    public function expenseData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return ['description' => null, ...Arr::except($data, ['participant_ids', 'shares'])];
    }

    /**
     * Participants concernes, pour une repartition entre certains.
     *
     * @return list<string>
     */
    public function participantIds(): array
    {
        /** @var list<string> */
        return $this->validated('participant_ids', []);
    }

    /**
     * Parts saisies, pour une repartition personnalisee.
     *
     * @return array<string, int>
     */
    public function customShares(): array
    {
        /** @var list<array{participant_id: string, amount_cents: int|string}> $shares */
        $shares = $this->validated('shares', []);

        return array_map(intval(...), array_column($shares, 'amount_cents', 'participant_id'));
    }
}
