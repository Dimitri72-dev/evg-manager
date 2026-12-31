<?php

declare(strict_types=1);

use App\Modules\Event\Http\Controllers\DashboardController;
use App\Modules\Event\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/events', [EventController::class, 'index']);
    Route::post('/events', [EventController::class, 'store']);
    Route::get('/events/{event}', [EventController::class, 'show'])->can('view', 'event');
    Route::get('/events/{event}/dashboard', DashboardController::class)->can('view', 'event');
    Route::patch('/events/{event}', [EventController::class, 'update'])->can('update', 'event');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->can('delete', 'event');
});
