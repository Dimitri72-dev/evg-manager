<?php

declare(strict_types=1);

use App\Modules\Accommodation\Http\Controllers\AccommodationController;
use App\Modules\Accommodation\Http\Controllers\GuestAccommodationController;
use App\Modules\Accommodation\Http\Controllers\RoomController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/accommodations')->scopeBindings()->group(function (): void {
    Route::get('/', [AccommodationController::class, 'index'])->middleware('can:view,event');

    Route::middleware('can:manageLogistics,event')->group(function (): void {
        Route::post('/', [AccommodationController::class, 'store']);
        Route::put('/{accommodation}', [AccommodationController::class, 'update']);
        Route::delete('/{accommodation}', [AccommodationController::class, 'destroy']);
        Route::post('/{accommodation}/rooms', [RoomController::class, 'store']);
        Route::put('/{accommodation}/rooms/{room}', [RoomController::class, 'update']);
        Route::delete('/{accommodation}/rooms/{room}', [RoomController::class, 'destroy']);
    });
});

Route::middleware(AuthenticateGuest::class)->get('guest/accommodations', GuestAccommodationController::class);
