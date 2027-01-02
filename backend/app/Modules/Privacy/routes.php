<?php

declare(strict_types=1);

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Privacy\Http\Controllers\ExportController;
use App\Modules\Privacy\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

Route::get('privacy', [PrivacyController::class, 'show']);

// L'archive reunit les donnees de tous : organisateur principal seulement.
Route::middleware(['auth:sanctum', 'can:delete,event'])->prefix('events/{event}')->group(function (): void {
    Route::get('/export', [ExportController::class, 'event'])->middleware('throttle:archives');
    Route::put('/retention', [PrivacyController::class, 'extend']);
});

Route::get('users/me/export', [ExportController::class, 'user'])->middleware(['auth:sanctum', 'throttle:exports']);
Route::get('guest/export', [ExportController::class, 'guest'])->middleware([AuthenticateGuest::class, 'throttle:exports']);
