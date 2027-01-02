<?php

declare(strict_types=1);

use App\Modules\Contact\Http\Controllers\ContactController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/contacts')->scopeBindings()->group(function (): void {
    Route::get('/', [ContactController::class, 'index'])->middleware('can:view,event');

    Route::middleware('can:update,event')->group(function (): void {
        Route::post('/', [ContactController::class, 'store']);
        Route::put('/{contact}', [ContactController::class, 'update']);
        Route::delete('/{contact}', [ContactController::class, 'destroy']);
    });
});

Route::get('guest/contacts', [ContactController::class, 'guest'])->middleware(AuthenticateGuest::class);
