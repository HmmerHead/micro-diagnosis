<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Pagination\Contracts\PaginatesResults;
use App\Modules\Pagination\Infrastructure\LaravelPaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaginatesResults::class, LaravelPaginator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-application', fn (User $user): bool => $user->is_active
            && $user->doctor()->exists());
    }
}
