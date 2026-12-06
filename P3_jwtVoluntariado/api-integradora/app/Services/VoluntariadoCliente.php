<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cliente del servicio de Voluntariado. El token del usuario se reenvia
 * tal cual y no se guarda en ningun sitio: la integradora no lo verifica
 * ni podria, porque no tiene la clave de firma.
 */
class VoluntariadoCliente
{
    private string $base;
    private int $timeout;

    public function __construct()
    {
        $this->base    = rtrim((string) config('servicios.voluntariado.url'), '/') . '/api';
        $this->timeout = (int) config('servicios.voluntariado.timeout');
    }

    private function cliente(?string $token = null): PendingRequest
    {
        $peticion = Http::baseUrl($this->base)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withoutRedirecting();

        return $token ? $peticion->withToken($token) : $peticion;
    }

    // --- Publicas --------------------------------------------------------

    public function login(array $credenciales): RespuestaServicio
    {
        return $this->ejecutar('auth/login',
            fn () => $this->cliente()->asJson()->post('auth/login', $credenciales));
    }

    public function oportunidades(array $filtros = []): RespuestaServicio
    {
        return $this->ejecutar('oportunidades',
            fn () => $this->cliente()->get('oportunidades', $filtros));
    }

    public function oportunidad(int $id): RespuestaServicio
    {
        return $this->ejecutar('oportunidades',
            fn () => $this->cliente()->get("oportunidades/$id"));
    }

    // --- Privadas: el token viaja, no se guarda --------------------------

    public function me(string $token): RespuestaServicio
    {
        return $this->ejecutar('me', fn () => $this->cliente($token)->get('me'));
    }

    public function inscripciones(string $token): RespuestaServicio
    {
        return $this->ejecutar('inscripciones',
            fn () => $this->cliente($token)->get('inscripciones'));
    }

    public function inscribirse(string $token, int $oportunidadId): RespuestaServicio
    {
        return $this->ejecutar('inscripciones',
            fn () => $this->cliente($token)->asJson()
                ->post('inscripciones', ['oportunidad_id' => $oportunidadId]));
    }

    public function cancelar(string $token, int $id): RespuestaServicio
    {
        return $this->ejecutar('inscripciones',
            fn () => $this->cliente($token)->patch("inscripciones/$id/cancelar"));
    }

    public function crearOportunidad(string $token, array $datos): RespuestaServicio
    {
        return $this->ejecutar('oportunidades',
            fn () => $this->cliente($token)->asJson()->post('oportunidades', $datos));
    }

    // --- Nucleo ----------------------------------------------------------

    private function ejecutar(string $recurso, callable $llamada): RespuestaServicio
    {
        try {
            $respuesta = $llamada();
        } catch (ConnectionException $e) {
            $esTimeout = str_contains(strtolower($e->getMessage()), 'timed out')
                      || str_contains(strtolower($e->getMessage()), 'timeout');

            $this->registrar($recurso, $esTimeout ? 'timeout' : 'conexion');

            return RespuestaServicio::fallo(
                $esTimeout ? 'Tiempo de espera agotado con Voluntariado.' : 'El servicio Voluntariado no responde.',
                $esTimeout ? 504 : 503
            );
        }

        return $this->interpretar($recurso, $respuesta);
    }

    private function interpretar(string $recurso, Response $respuesta): RespuestaServicio
    {
        $cuerpo = $respuesta->json();
        $estado = $respuesta->status();

        $trasladables = [200, 201, 401, 403, 404, 409, 422];

        if (! in_array($estado, $trasladables, true) || ! is_array($cuerpo)) {
            $this->registrar($recurso, is_array($cuerpo) ? "estado_$estado" : 'json_invalido');

            return RespuestaServicio::fallo('Respuesta no valida de Voluntariado.', 502);
        }

        return $respuesta->successful()
            ? RespuestaServicio::exito($cuerpo, $estado)
            : RespuestaServicio::fallo($cuerpo['message'] ?? 'Error remoto.', $estado);
    }

    /** Traza sin credenciales ni tokens. */
    private function registrar(string $recurso, string $motivo): void
    {
        Log::warning('fallo_dependencia', [
            'servicio' => 'voluntariado',
            'recurso'  => $recurso,
            'motivo'   => $motivo,
        ]);
    }
}
