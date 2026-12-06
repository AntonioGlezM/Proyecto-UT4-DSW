<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Limite configurable por entorno: GATEWAY_RATE_LIMIT y GATEWAY_RATE_MINUTES.
        RateLimiter::for('pasarela', function (Request $peticion) {
            return Limit::perMinutes(
                (int) config('destinos.limite.minutos'),
                (int) config('destinos.limite.peticiones')
            )->by($peticion->ip())->response(function () {
                return response()->json(
                    ['message' => 'Demasiadas peticiones a la pasarela.'], 429
                );
            });
        });
    }
}
