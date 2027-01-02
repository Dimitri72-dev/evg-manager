<?php

declare(strict_types=1);

use App\Modules\Map\Http\Controllers\MapController;
use App\Modules\Participant\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::get('events/{event}/map', [MapController::class, 'index'])->middleware(['auth:sanctum', 'can:view,event']);
Route::get('guest/map', [MapController::class, 'guest'])->middleware(AuthenticateGuest::class);
