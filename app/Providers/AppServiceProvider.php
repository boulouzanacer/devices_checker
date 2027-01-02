<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\View;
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
        // Alimente la cloche de notifications (en-tete) sur toutes les pages.
        View::composer('layouts.app', function ($view) {
            if (! auth()->check()) {
                return;
            }

            $view->with('unreadNotifications', Notification::whereNull('read_at')->count());
            $view->with('latestNotifications', Notification::latest()->limit(10)->get());
        });
    }
}
