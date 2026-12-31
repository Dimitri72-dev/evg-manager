<?php

declare(strict_types=1);

use App\Shared\Http\HealthController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

// Sans session : l'endpoint doit repondre meme si la base est indisponible.
Route::get('/health', HealthController::class)
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->name('health');

// Chaque module declare ses propres routes.
foreach (glob(app_path('Modules/*/routes.php')) ?: [] as $moduleRoutes) {
    require $moduleRoutes;
}
