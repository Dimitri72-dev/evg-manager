<?php

declare(strict_types=1);

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Planning\Http\Controllers\PlanningController;
use App\Modules\Planning\Http\Controllers\PlanningExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/planning')->scopeBindings()->group(function (): void {
    Route::get('/', [PlanningController::class, 'index'])->middleware('can:view,event');
    Route::get('/export', [PlanningExportController::class, 'show'])->middleware(['can:view,event', 'throttle:exports']);

    Route::middleware('can:manageProgram,event')->group(function (): void {
        Route::post('/', [PlanningController::class, 'store']);
        Route::put('/{scheduleItem}', [PlanningController::class, 'update']);
        Route::delete('/{scheduleItem}', [PlanningController::class, 'destroy']);
    });
});

Route::get('guest/planning/export', [PlanningExportController::class, 'guest'])->middleware([AuthenticateGuest::class, 'throttle:exports']);
Route::get('guest/planning', [PlanningController::class, 'guest'])->middleware(AuthenticateGuest::class);
