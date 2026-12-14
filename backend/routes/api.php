<?php

use App\Modules\Health\Http\HealthController;
use App\Modules\Pacient\Http\PacientController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);
    Route::apiResource('pacients', PacientController::class, [
        'parameters' => ['pacients' => 'pacient'],
    ]);
});
