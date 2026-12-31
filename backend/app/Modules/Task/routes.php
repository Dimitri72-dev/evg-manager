<?php

declare(strict_types=1);

use App\Modules\Task\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/tasks')->scopeBindings()->group(function (): void {
    Route::get('/', [TaskController::class, 'index'])->middleware('can:view,event');

    Route::middleware('can:manageTasks,event')->group(function (): void {
        Route::post('/', [TaskController::class, 'store']);
        Route::put('/{task}', [TaskController::class, 'update']);
        Route::patch('/{task}/status', [TaskController::class, 'setStatus']);
        Route::delete('/{task}', [TaskController::class, 'destroy']);
    });
});
