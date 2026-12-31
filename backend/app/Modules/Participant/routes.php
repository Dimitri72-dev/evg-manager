<?php

declare(strict_types=1);

use App\Modules\Participant\Http\Controllers\AccessTokenController;
use App\Modules\Participant\Http\Controllers\GuestController;
use App\Modules\Participant\Http\Controllers\InvitationController;
use App\Modules\Participant\Http\Controllers\ParticipantController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/participants')->scopeBindings()->group(function (): void {
    Route::middleware('can:view,event')->group(function (): void {
        Route::get('/', [ParticipantController::class, 'index']);
        Route::get('/{participant}', [ParticipantController::class, 'show']);
    });

    Route::middleware('can:manageParticipants,event')->group(function (): void {
        Route::post('/', [ParticipantController::class, 'store']);
        Route::patch('/{participant}', [ParticipantController::class, 'update']);
        Route::delete('/{participant}', [ParticipantController::class, 'destroy']);
        Route::get('/{participant}/access-tokens', [AccessTokenController::class, 'index']);
        Route::post('/{participant}/access-tokens', [AccessTokenController::class, 'store']);
        Route::delete('/{participant}/access-tokens/{accessToken}', [AccessTokenController::class, 'destroy']);
    });
});

Route::post('events/{event}/invitations', [InvitationController::class, 'store'])
    ->middleware(['auth:sanctum', 'can:manageParticipants,event']);

Route::prefix('guest')->group(function (): void {
    Route::post('/session', [GuestController::class, 'open'])->middleware('throttle:auth');

    Route::middleware(AuthenticateGuest::class)->group(function (): void {
        Route::get('/session', [GuestController::class, 'show']);
        Route::delete('/session', [GuestController::class, 'close']);
        Route::put('/rsvp', [GuestController::class, 'rsvp']);
        Route::patch('/me', [GuestController::class, 'update']);
    });
});
