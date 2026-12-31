<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Finance\Actions\AccountsLock;
use App\Modules\Finance\Http\Requests\BudgetRequest;
use App\Modules\Finance\Queries\BudgetSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Budget previsionnel d'un evenement.
 */
final class BudgetController
{
    /**
     * Compare le prevu et le depense.
     */
    public function show(Event $event, BudgetSummary $summary): JsonResponse
    {
        return response()->json(['data' => $summary->handle($event)]);
    }

    /**
     * Remplace le budget. Une prevision ne modifie aucun compte : elle reste libre apres la cloture.
     */
    public function update(BudgetRequest $request, Event $event, AccountsLock $lock): Response
    {
        $lock->run($event, function (Event $event) use ($request): void {
            $event->budgetLines()->delete();
            $event->budgetLines()->createMany($request->lines());
        });

        return response()->noContent();
    }
}
