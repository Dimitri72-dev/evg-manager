<?php

declare(strict_types=1);

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Transport\Http\Controllers\GuestTripController;
use App\Modules\Transport\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/trips')->scopeBindings()->group(function (): void {
    Route::get('/', [TripController::class, 'index'])->middleware('can:view,event');

    Route::middleware('can:manageLogistics,event')->group(function (): void {
        Route::post('/', [TripController::class, 'store']);
        Route::put('/{trip}', [TripController::class, 'update']);
        Route::delete('/{trip}', [TripController::class, 'destroy']);
        Route::put('/{trip}/passengers/{participantId}', [TripController::class, 'addPassenger'])->whereUuid('participantId');
        Route::delete('/{trip}/passengers/{participantId}', [TripController::class, 'removePassenger'])->whereUuid('participantId');
    });
});

Route::middleware(AuthenticateGuest::class)->prefix('guest/trips')->group(function (): void {
    Route::get('/', [GuestTripController::class, 'index']);
    Route::put('/{tripId}/seat', [GuestTripController::class, 'join'])->whereUuid('tripId');
    Route::delete('/{tripId}/seat', [GuestTripController::class, 'leave'])->whereUuid('tripId');
});
