<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        // Postgres errors on a non-numeric id where MySQL just finds nothing; keep those a 404.
        Route::patterns(array_fill_keys(
            ['owner', 'dog', 'attendance', 'booking', 'payment', 'setting', 'user'],
            '[0-9]+'
        ));
    }
}
