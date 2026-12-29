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
            Route::get('/pacients', [PacientController::class, 'index'])->name('patients.index');
            Route::post('/pacients', [PacientController::class, 'store'])->name('patients.store');
            Route::get('/pacients/{pacient}', [PacientController::class, 'show'])->name('patients.show');
            Route::match(['put', 'patch'], '/pacients/{pacient}', [PacientController::class, 'update'])
                ->name('patients.update');
            Route::delete('/pacients/{pacient}', [PacientController::class, 'destroy'])
                ->name('patients.destroy');
            Route::get(
                '/pacients/{pacient}/tipo-avaliacoes',
                [PacientTipoAvaliacaoController::class, 'index'],
            );
            Route::post(
                '/pacients/{pacient}/tipo-avaliacoes',
                [PacientTipoAvaliacaoController::class, 'store'],
            );
            Route::get(
                '/pacients/{pacient}/tipo-avaliacoes/{avaliacao}',
                [PacientTipoAvaliacaoController::class, 'show'],
            );
            Route::post(
                '/pacients/{pacient}/tipo-avaliacoes/{avaliacao}/correcoes',
                [PacientTipoAvaliacaoController::class, 'correct'],
            );
        });
    });
});
