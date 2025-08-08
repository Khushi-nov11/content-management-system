<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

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
        // Route::middleware('api') // or 'web' if needed
        //     ->prefix('cms')      // optional: adds /cms prefix
        //     ->group(base_path('routes/cms.php'));
    }
}
