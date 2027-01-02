<?php

declare(strict_types=1);

use App\Modules\Participant\Http\Controllers\AccessTokenController;
use App\Modules\Participant\Http\Controllers\GuestController;
use App\Modules\Participant\Http\Controllers\InvitationController;
use App\Modules\Participant\Http\Controllers\JoinController;
use App\Modules\Participant\Http\Controllers\JoinLinkController;
use App\Modules\Participant\Http\Controllers\JoinRequestController;
use App\Modules\Participant\Http\Controllers\ParticipantController;
use App\Modules\Participant\Http\Controllers\ReminderController;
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

Route::put('events/{event}/reminders', [ReminderController::class, 'update'])
    ->middleware(['auth:sanctum', 'can:manageParticipants,event']);
// POST seulement : les antivirus et messageries ouvrent d'eux-memes les liens recus.
Route::post('reminders/unsubscribe/{token}', [ReminderController::class, 'unsubscribe'])->middleware('throttle:auth');

// Lecture comprise : une demande contient l'adresse email d'un tiers.
Route::middleware(['auth:sanctum', 'can:manageParticipants,event'])->prefix('events/{event}')->scopeBindings()->group(function (): void {
    Route::get('/join-links', [JoinLinkController::class, 'index']);
    Route::post('/join-links', [JoinLinkController::class, 'store']);
    Route::delete('/join-links/{joinLink}', [JoinLinkController::class, 'destroy']);
    Route::get('/join-requests', [JoinRequestController::class, 'index']);
    Route::post('/join-requests/{joinRequest}/approve', [JoinRequestController::class, 'approve']);
    Route::delete('/join-requests/{joinRequest}', [JoinRequestController::class, 'destroy']);
});

Route::middleware('throttle:auth')->prefix('join')->group(function (): void {
    Route::post('/', [JoinController::class, 'store']);
    Route::post('/preview', [JoinController::class, 'show']);
});

Route::prefix('guest')->group(function (): void {
    Route::post('/session', [GuestController::class, 'open'])->middleware('throttle:auth');

    Route::middleware(AuthenticateGuest::class)->group(function (): void {
        Route::get('/session', [GuestController::class, 'show']);
        Route::delete('/session', [GuestController::class, 'close']);
        Route::put('/rsvp', [GuestController::class, 'rsvp']);
        Route::patch('/me', [GuestController::class, 'update']);
    });
});
