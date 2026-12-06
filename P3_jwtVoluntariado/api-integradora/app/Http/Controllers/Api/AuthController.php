<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VoluntariadoCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private VoluntariadoCliente $voluntariado) {}

    /** Delega el login. Las credenciales no se guardan aqui. */
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $respuesta = $this->voluntariado->login($datos);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /** Extrae el Bearer de la peticion del cliente. */
    public static function tokenDe(Request $request): ?string
    {
        $cabecera = (string) $request->header('Authorization', '');

        if (! str_starts_with($cabecera, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($cabecera, 7));

        return $token === '' ? null : $token;
    }
}
