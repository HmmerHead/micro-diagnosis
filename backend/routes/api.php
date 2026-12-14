<?php

use App\Modules\Auth\Http\AuthController;
use App\Modules\Health\Http\HealthController;
use App\Modules\Pacient\Http\PacientController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);
    Route::middleware('web')->group(function (): void {
        Route::get('/auth/csrf', [AuthController::class, 'csrf']);
        Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::middleware(['auth', 'can:access-application'])->group(function (): void {
            Route::get('/auth/user', [AuthController::class, 'user']);
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::apiResource('pacients', PacientController::class, [
                'parameters' => ['pacients' => 'pacient'],
            ])->except('destroy');
            Route::delete('/pacients/{pacient}', [PacientController::class, 'destroy'])
                ->middleware('can:delete-pacients');
        });
    });
});
