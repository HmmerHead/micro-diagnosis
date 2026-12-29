<?php

use App\Modules\Auth\Http\AuthController;
use App\Modules\Dashboard\Http\DashboardController;
use App\Modules\Health\Http\HealthController;
use App\Modules\Pacient\Http\PacientController;
use App\Modules\Pacient\Http\PacientTipoAvaliacaoController;
use App\Modules\Pacient\Http\PacientTipoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);
    Route::middleware('web')->group(function (): void {
        Route::get('/auth/csrf', [AuthController::class, 'csrf']);
        Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::middleware(['auth', 'can:access-application'])->group(function (): void {
            Route::get('/auth/user', [AuthController::class, 'user']);
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::get('/dashboard', DashboardController::class.'@show');
            Route::get('/pacient-tipos', [PacientTipoController::class, 'index']);
            Route::get('/patients', [PacientController::class, 'index']);
            Route::post('/patients', [PacientController::class, 'store']);
            Route::get('/patients/{pacient}', [PacientController::class, 'show']);
            Route::match(['put', 'patch'], '/patients/{pacient}', [PacientController::class, 'update']);
            Route::delete('/patients/{pacient}', [PacientController::class, 'destroy']);
            Route::get(
                '/patients/{pacient}/tipo-avaliacoes',
                [PacientTipoAvaliacaoController::class, 'index'],
            );
            Route::post(
                '/patients/{pacient}/tipo-avaliacoes',
                [PacientTipoAvaliacaoController::class, 'store'],
            );
            Route::get(
                '/patients/{pacient}/tipo-avaliacoes/{avaliacao}',
                [PacientTipoAvaliacaoController::class, 'show'],
            );
            Route::post(
                '/patients/{pacient}/tipo-avaliacoes/{avaliacao}/correcoes',
                [PacientTipoAvaliacaoController::class, 'correct'],
            );
            Route::apiResource('pacients', PacientController::class, [
                'parameters' => ['pacients' => 'pacient'],
            ]);
        });
    });
});
