<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AgendaCliente;
use App\Services\BibliotecaCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function __construct(
        private BibliotecaCliente $biblioteca,
        private AgendaCliente $agenda,
    ) {}

    /**
     * Combina identidad y reservas (privadas, con token) con la agenda
     * (publica, sin token). Si falla Agenda el panel es parcial; si falla
     * Biblioteca no se devuelve ningun dato privado.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $identidad = $this->biblioteca->me($token);

        if (! $identidad->ok) {
            return response()->json(['message' => $identidad->error], $identidad->estado);
        }

        $reservas = $this->biblioteca->reservas($token);

        if (! $reservas->ok) {
            return response()->json(['message' => $reservas->error], $reservas->estado);
        }

        // Agenda se consulta SIN token: esta fuera de la frontera de confianza.
        $actividades  = $this->agenda->actividades();
        $advertencias = [];

        if (! $actividades->ok) {
            $advertencias[] = 'No se pudieron obtener las actividades: ' . $actividades->error;
        }

        return response()->json([
            'usuario'        => $identidad->datos,
            'reservas'       => $reservas->datos['data'] ?? $reservas->datos,
            'actividades'    => $actividades->ok ? ($actividades->datos['data'] ?? $actividades->datos) : [],
            'estado_fuentes' => [
                'biblioteca' => 'ok',
                'agenda'     => $actividades->ok ? 'ok' : 'no_disponible',
            ],
            'advertencias'   => $advertencias,
            'parcial'        => ! $actividades->ok,
        ], 200);
    }
}
