<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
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
        // Pagination memakai gaya Bootstrap 5 (bawaan Laravel memakai Tailwind sehingga ikon menjadi sangat besar)
        Paginator::useBootstrapFive();

        // Ingat peran terakhir yang login di browser ini (hanya petunjuk arah login, bukan untuk autentikasi)
        Event::listen(Login::class, function (Login $event) {
            Cookie::queue('login_role', (string) $event->user->role, 60 * 24 * 30);
        });
    }
}
