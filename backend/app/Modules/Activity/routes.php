<?php

declare(strict_types=1);

use App\Modules\Activity\Http\Controllers\ActivityController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}/activities')->scopeBindings()->group(function (): void {
    Route::get('/', [ActivityController::class, 'index'])->middleware('can:view,event');

    Route::middleware('can:manageProgram,event')->group(function (): void {
        Route::post('/', [ActivityController::class, 'store']);
        Route::put('/order', [ActivityController::class, 'order']);
        Route::put('/{activity}', [ActivityController::class, 'update'])->whereUuid('activity');
        Route::delete('/{activity}', [ActivityController::class, 'destroy']);
    });
});
