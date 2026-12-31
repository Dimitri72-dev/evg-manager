<?php

declare(strict_types=1);

use App\Modules\Event\Http\Controllers\DashboardController;
use App\Modules\Event\Http\Controllers\EventController;
use App\Modules\Event\Http\Controllers\MemberController;
use App\Modules\Event\Http\Controllers\MemberInvitationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/events', [EventController::class, 'index']);
    Route::post('/events', [EventController::class, 'store']);
    Route::get('/events/{event}', [EventController::class, 'show'])->can('view', 'event');
    Route::get('/events/{event}/dashboard', DashboardController::class)->can('view', 'event');
    Route::patch('/events/{event}', [EventController::class, 'update'])->can('update', 'event');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->can('delete', 'event');

    Route::delete('/events/{event}/membership', [MemberController::class, 'leave'])->can('view', 'event');
    Route::scopeBindings()->prefix('/events/{event}')->can('manageMembers', 'event')->group(function (): void {
        Route::get('/members', [MemberController::class, 'index']);
        Route::patch('/members/{member}', [MemberController::class, 'update']);
        Route::delete('/members/{member}', [MemberController::class, 'destroy']);
        Route::post('/member-invitations', [MemberController::class, 'invite']);
        Route::delete('/member-invitations/{memberInvitation}', [MemberController::class, 'cancel']);
    });

    // Invitations recues : aucune ne revele son existence a un autre compte.
    Route::get('/member-invitations', [MemberInvitationController::class, 'index']);
    Route::post('/member-invitations/{invitationId}/accept', [MemberInvitationController::class, 'accept'])->whereUuid('invitationId');
    Route::delete('/member-invitations/{invitationId}', [MemberInvitationController::class, 'decline'])->whereUuid('invitationId');
});
