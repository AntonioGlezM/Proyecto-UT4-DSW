<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Asigna un identificador de correlacion a cada peticion para poder seguirla
 * en los registros de la integradora y de la pasarela.
 */
class IdentificadorCorrelacion
{
    public const CABECERA = 'X-Correlation-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $recibido = (string) $request->header(self::CABECERA, '');

        // Solo se acepta el identificador del cliente si tiene forma inocua;
        // en cualquier otro caso se genera uno nuevo.
        $correlacion = preg_match('/^[A-Za-z0-9-]{8,64}$/', $recibido)
            ? $recibido
            : (string) Str::uuid();

        $request->headers->set(self::CABECERA, $correlacion);
        app()->instance('correlacion', $correlacion);

        $respuesta = $next($request);
        $respuesta->headers->set(self::CABECERA, $correlacion);

        return $respuesta;
    }
}
