<?php

declare(strict_types=1);

use App\Modules\User\Http\Controllers\AdminUserController;
use App\Modules\User\Http\Controllers\AuthController;
use App\Modules\User\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::middleware('throttle:account-email')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:sanctum', 'throttle:auth'])->group(function (): void {
    Route::patch('/users/me', [ProfileController::class, 'update']);
    Route::delete('/users/me', [ProfileController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'can:administer'])->prefix('admin')->group(function (): void {
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::patch('/users/{user}', [AdminUserController::class, 'update'])->whereUuid('user');
});
