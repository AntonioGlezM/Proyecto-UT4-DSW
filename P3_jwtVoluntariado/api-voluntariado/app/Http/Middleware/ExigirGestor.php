<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autorizacion por rol. El rol se lee del usuario de la base de datos,
 * nunca del cuerpo de la peticion ni de una claim del token.
 */
class ExigirGestor
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario === null || $usuario->rol !== 'gestor') {
            return response()->json(['message' => 'Hace falta el rol de gestor.'], 403);
        }

        return $next($request);
    }
}
