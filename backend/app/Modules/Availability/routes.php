<?php

declare(strict_types=1);

use App\Modules\Availability\Http\Controllers\DateOptionController;
use App\Modules\Availability\Http\Controllers\GuestDateController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/date-options')->scopeBindings()->group(function (): void {
    Route::get('/', [DateOptionController::class, 'index'])->middleware('can:view,event');
    Route::put('/{dateOption}/answer', [DateOptionController::class, 'answer'])->middleware('can:vote,event');

    Route::middleware('can:update,event')->group(function (): void {
        Route::post('/', [DateOptionController::class, 'store']);
        Route::delete('/{dateOption}', [DateOptionController::class, 'destroy']);
    });
});

Route::middleware(AuthenticateGuest::class)->prefix('guest/date-options')->group(function (): void {
    Route::get('/', [GuestDateController::class, 'index']);
    Route::put('/{optionId}/answer', [GuestDateController::class, 'answer'])->whereUuid('optionId');
});
