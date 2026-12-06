<?php

namespace App\Http\Middleware;

use App\Exceptions\TokenInvalido;
use App\Services\ServicioJwt;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege las rutas privadas. Verifica la firma y las claims ANTES de
 * fiarse de nada de lo que el token diga.
 */
class AutenticarJwt
{
    public function __construct(private ServicioJwt $jwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        try {
            $claims  = $this->jwt->verificar($token);
            $usuario = $this->jwt->usuarioDe($claims);
        } catch (TokenInvalido $e) {
            // El motivo queda en el registro; al cliente solo le llega un 401.
            Log::warning('jwt_rechazado', ['motivo' => $e->motivo]);

            return response()->json(['message' => 'Token no valido.'], 401);
        }

        $request->setUserResolver(fn () => $usuario);
        $request->attributes->set('jwt_claims', $claims);

        return $next($request);
    }

    private function tokenDe(Request $request): ?string
    {
        $cabecera = (string) $request->header('Authorization', '');

        if (! str_starts_with($cabecera, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($cabecera, 7));

        return $token === '' ? null : $token;
    }
}
