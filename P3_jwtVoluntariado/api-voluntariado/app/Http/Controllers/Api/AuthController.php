<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ServicioJwt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private ServicioJwt $jwt) {}

    /** Valida credenciales contra el hash y emite el JWT. */
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = User::where('email', $datos['email'])->first();

        // Mismo mensaje tanto si falla el correo como la contrasena.
        if ($usuario === null || ! Hash::check($datos['password'], $usuario->password)) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        $emitido = $this->jwt->emitir($usuario);

        return response()->json([
            'access_token' => $emitido['access_token'],
            'token_type'   => $emitido['token_type'],
            'expires_in'   => $emitido['expires_in'],
            'usuario'      => [
                'id'     => $usuario->id,
                'nombre' => $usuario->nombre,
                'email'  => $usuario->email,
                'rol'    => $usuario->rol,
            ],
        ], 200);
    }

    /** Identidad del portador del token. */
    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $claims  = $request->attributes->get('jwt_claims', []);

        return response()->json([
            'id'     => $usuario->id,
            'nombre' => $usuario->nombre,
            'email'  => $usuario->email,
            'rol'    => $usuario->rol,
            // Se muestran las claims, no el token: sirven para la memoria
            // sin publicar nada que permita suplantar a nadie.
            'claims' => [
                'iss' => $claims['iss'] ?? null,
                'aud' => $claims['aud'] ?? null,
                'sub' => $claims['sub'] ?? null,
                'iat' => $claims['iat'] ?? null,
                'exp' => $claims['exp'] ?? null,
            ],
        ], 200);
    }
}
