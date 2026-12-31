<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Enums\ExpenseCategory;
use App\Modules\Participant\Enums\ParticipantStatus;

/**
 * Compare les depenses au budget previsionnel.
 */
final readonly class BudgetSummary
{
    /**
     * Prevu et depense, au total et par categorie, en centimes.
     *
     * Le montant par personne concerne les confirmes, hors futur marie, et est arrondi au centime superieur
     * pour que la somme couvre le budget ; il est nul si personne n'est confirme.
     *
     * @return array{planned_cents: int, spent_cents: int, payers: int, per_person_cents: int|null, categories: list<array{category: ExpenseCategory, planned_cents: int, spent_cents: int}>}
     */
    public function handle(Event $event): array
    {
        $planned = $event->budgetLines()->pluck('amount_cents', 'category')->all();
        $spent = $event->expenses()->groupBy('category')->selectRaw('category, sum(amount_cents) as total')->pluck('total', 'category')->all();
        $payers = $event->participants()->where('status', ParticipantStatus::Confirmed)->where('is_honoree', false)->count();
        $categories = array_map(fn (ExpenseCategory $category): array => [
            'category' => $category,
            'planned_cents' => (int) ($planned[$category->value] ?? 0),
            'spent_cents' => (int) ($spent[$category->value] ?? 0),
        ], ExpenseCategory::cases());
        $total = array_sum(array_column($categories, 'planned_cents'));

        return [
            'planned_cents' => $total,
            'spent_cents' => array_sum(array_column($categories, 'spent_cents')),
            'payers' => $payers,
            'per_person_cents' => $payers > 0 ? intdiv($total + $payers - 1, $payers) : null,
            'categories' => $categories,
        ];
    }
}
