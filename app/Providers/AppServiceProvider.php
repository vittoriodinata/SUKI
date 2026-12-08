<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Competition;
use App\Models\Winner;
use App\Policies\CompetitionPolicy;
use App\Policies\WinnerPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Competition::class, CompetitionPolicy::class);
        Gate::policy(Winner::class, WinnerPolicy::class);
    }
}
