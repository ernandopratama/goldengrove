<?php

namespace App\Providers;

use Illuminate\Foundation\Console\DevCommand;
use Illuminate\Support\Facades\Gate;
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

        // Ability = nama permission (D-032). Tanpa izin: null, jadi Policy/Gate lain tetap berlaku.
        Gate::before(fn ($user, string $ability) => $user->hasPermission($ability) ? true : null);
    }
}
