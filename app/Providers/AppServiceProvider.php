<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // Detrás de un túnel HTTPS (Dev Tunnels, ngrok, etc.) algunos proxies
        // envían X-Forwarded-Host con el host interno. Si la petición trae esas
        // cabeceras, se fija la raíz pública configurada en APP_URL para que
        // formularios, redirecciones y assets no apunten a localhost.
        if (request()->hasHeader('X-Forwarded-Host') || request()->hasHeader('X-Forwarded-Proto')) {
            URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
        }

        // Limita las peticiones API por usuario autenticado o IP.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
