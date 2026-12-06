<?php

use App\Http\Middleware\IdentificadorCorrelacion;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Toda peticion de API lleva identificador de correlacion.
        $middleware->api(append: [
            IdentificadorCorrelacion::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // La pasarela nunca devuelve trazas internas, ni con APP_DEBUG activo.
        $exceptions->render(function (Throwable $e, Request $peticion) {
            if (! $peticion->is('api/*')) {
                return null;
            }

            if ($e instanceof Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return response()->json(
                    ['message' => $e->getMessage() ?: 'Peticion no valida.'],
                    $e->getStatusCode()
                );
            }

            report($e);

            return response()->json(['message' => 'Error interno de la pasarela.'], 500);
        });
    })->create();
