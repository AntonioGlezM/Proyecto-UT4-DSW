<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BibliotecaCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private BibliotecaCliente $biblioteca) {}

    /** Delega el login en Biblioteca. No guarda credenciales ni token. */
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $respuesta = $this->biblioteca->login($datos['email'], $datos['password']);

        if (! $respuesta->ok) {
            return response()->json(['message' => $respuesta->error], $respuesta->estado);
        }

        return response()->json($respuesta->datos, 200);
    }

    /** Revoca en Biblioteca el token que trae la peticion. */
    public function logout(Request $request): JsonResponse
    {
        $token = $this->token($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $respuesta = $this->biblioteca->logout($token);

        if (! $respuesta->ok) {
            return response()->json(['message' => $respuesta->error], $respuesta->estado);
        }

        return response()->json($respuesta->datos, 200);
    }

    /** Extrae el Bearer sin almacenarlo en ningun sitio. */
    public static function tokenDe(Request $request): ?string
    {
        $cabecera = $request->header('Authorization', '');

        return str_starts_with($cabecera, 'Bearer ')
            ? substr($cabecera, 7)
            : null;
    }

    private function token(Request $request): ?string
    {
        return self::tokenDe($request);
    }
}
