<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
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
        // In production, refuse commands that drop or empty the database:
        // db:wipe, migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback.
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
