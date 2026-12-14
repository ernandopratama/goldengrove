<?php

namespace App\Providers;

use Illuminate\Foundation\Console\DevCommand;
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
        // `composer dev` / `php artisan dev` (server, queue, Vite) hanya untuk mesin lokal.
        DevCommand::prohibit(! $this->app->isLocal());
    }
}
