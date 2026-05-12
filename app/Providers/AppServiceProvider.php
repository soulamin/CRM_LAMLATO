<?php

namespace App\Providers;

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
        if (app()->runningInConsole()) {
            return;
        }

        if (auth()->check()) {
            $settings = (array) (auth()->user()->settings ?? []);
            $locale = $settings['locale'] ?? null;

            if (in_array($locale, ['pt_BR', 'en'], true)) {
                app()->setLocale($locale);
            }
        }
    }
}
