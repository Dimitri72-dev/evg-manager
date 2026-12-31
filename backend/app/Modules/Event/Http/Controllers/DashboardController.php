<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers;

use App\Modules\Event\Models\Event;
use App\Modules\Event\Queries\EventDashboard;
use Illuminate\Http\JsonResponse;

/**
 * Tableau de bord d'un evenement.
 */
final class DashboardController
{
    /**
     * Renvoie les indicateurs d'avancement.
     */
    public function __invoke(Event $event, EventDashboard $dashboard): JsonResponse
    {
        return new JsonResponse(['data' => $dashboard->handle($event, now()->toImmutable())]);
    }
}
