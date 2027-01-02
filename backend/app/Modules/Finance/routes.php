<?php

declare(strict_types=1);

use App\Modules\Finance\Http\Controllers\AccountsController;
use App\Modules\Finance\Http\Controllers\BudgetController;
use App\Modules\Finance\Http\Controllers\ContributionController;
use App\Modules\Finance\Http\Controllers\ExpenseController;
use App\Modules\Finance\Http\Controllers\ReceiptController;
use App\Modules\Finance\Http\Controllers\TransferController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('events/{event}')->scopeBindings()->group(function (): void {
    Route::middleware('can:view,event')->group(function (): void {
        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::get('/expenses/{expense}/receipt', [ReceiptController::class, 'show']);
        Route::get('/budget', [BudgetController::class, 'show']);
        Route::get('/contributions', [ContributionController::class, 'index']);
        Route::get('/settlement', [AccountsController::class, 'show']);
    });

    Route::middleware('can:manageFinances,event')->group(function (): void {
        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update']);
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);
        // POST : PHP ne lit pas les fichiers d'une requete PUT.
        Route::post('/expenses/{expense}/receipt', [ReceiptController::class, 'store'])->middleware('throttle:uploads');
        Route::delete('/expenses/{expense}/receipt', [ReceiptController::class, 'destroy']);
        Route::put('/budget', [BudgetController::class, 'update']);
        Route::put('/contributions', [ContributionController::class, 'update']);
        Route::post('/contributions', [ContributionController::class, 'store']);
        Route::post('/transfers', [TransferController::class, 'store']);
        Route::delete('/transfers/{transfer}', [TransferController::class, 'destroy']);
        Route::put('/accounts/treasurer', [AccountsController::class, 'treasurer']);
        Route::post('/accounts/close', [AccountsController::class, 'close']);
        Route::post('/accounts/reopen', [AccountsController::class, 'reopen']);
    });
});

Route::get('guest/finances', [AccountsController::class, 'guest'])->middleware(AuthenticateGuest::class);
