<?php

declare(strict_types=1);

use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use App\Modules\Poll\Http\Controllers\GuestPollController;
use App\Modules\Poll\Http\Controllers\PollController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/polls')->scopeBindings()->group(function (): void {
    Route::get('/', [PollController::class, 'index'])->middleware('can:view,event');
    Route::put('/{poll}/vote', [PollController::class, 'vote'])->middleware('can:vote,event');

    Route::middleware('can:manageProgram,event')->group(function (): void {
        Route::post('/', [PollController::class, 'store']);
        Route::put('/{poll}', [PollController::class, 'update']);
        Route::put('/{poll}/deadline', [PollController::class, 'setDeadline']);
        Route::post('/{poll}/close', [PollController::class, 'close']);
        Route::delete('/{poll}', [PollController::class, 'destroy']);
    });
});

Route::middleware(AuthenticateGuest::class)->prefix('guest/polls')->group(function (): void {
    Route::get('/', [GuestPollController::class, 'index']);
    Route::put('/{pollId}/vote', [GuestPollController::class, 'vote'])->whereUuid('pollId');
});
