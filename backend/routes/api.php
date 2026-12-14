<?php

use App\Modules\Health\Http\HealthController;
use App\Modules\Person\Http\PersonController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);
    Route::apiResource('people', PersonController::class);
});
