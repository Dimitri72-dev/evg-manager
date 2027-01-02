<?php

declare(strict_types=1);

use App\Modules\Gallery\Http\Controllers\GuestPhotoController;
use App\Modules\Gallery\Http\Controllers\PhotoController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/gallery')->scopeBindings()->group(function (): void {
    Route::middleware('can:view,event')->group(function (): void {
        Route::get('/', [PhotoController::class, 'index']);
        Route::get('/{photo}/{size}', [PhotoController::class, 'show']);
    });
    Route::middleware('can:sharePhotos,event')->group(function (): void {
        Route::post('/', [PhotoController::class, 'store'])->middleware('throttle:uploads');
        Route::put('/{photo}', [PhotoController::class, 'update'])->whereUuid('photo');
        Route::delete('/{photo}', [PhotoController::class, 'destroy']);
    });
    Route::put('/visibility', [PhotoController::class, 'updateAll'])->middleware('can:update,event');
});

Route::middleware(AuthenticateGuest::class)->prefix('guest/gallery')->whereUuid('photo')->group(function (): void {
    Route::get('/', [GuestPhotoController::class, 'index']);
    Route::post('/', [GuestPhotoController::class, 'store'])->middleware('throttle:uploads');
    Route::get('/{photo}/{size}', [GuestPhotoController::class, 'show']);
    Route::delete('/{photo}', [GuestPhotoController::class, 'destroy']);
});
