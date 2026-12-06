<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInscripcionRequest;
use App\Http\Resources\InscripcionResource;
use App\Models\Inscripcion;
use App\Models\Oportunidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InscripcionController extends Controller
{
    /** Solo las del usuario del token. */
    public function index(Request $request)
    {
        $inscripciones = Inscripcion::with('oportunidad')
            ->where('usuario_id', $request->user()->id)
            ->orderBy('id')
            ->get();

        return InscripcionResource::collection($inscripciones);
    }

    /**
     * Inscripcion propia. Plazas e inscripcion se actualizan de forma
     * atomica, con bloqueo para que dos peticiones simultaneas no se
     * lleven la misma ultima plaza.
     */
    public function store(StoreInscripcionRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $id      = (int) $request->validated()['oportunidad_id'];

        try {
            $inscripcion = DB::transaction(function () use ($usuario, $id) {
                $oportunidad = Oportunidad::lockForUpdate()->findOrFail($id);

                $duplicada = Inscripcion::where('usuario_id', $usuario->id)
                    ->where('oportunidad_id', $oportunidad->id)
                    ->where('estado', 'activa')
                    ->exists();

                if ($duplicada) {
                    abort(409, 'Ya existe una inscripcion activa en esa oportunidad.');
                }

                if ($oportunidad->estado !== 'abierta') {
                    abort(409, 'La oportunidad no admite inscripciones.');
                }

                if ($oportunidad->plazas_disponibles < 1) {
                    abort(409, 'No quedan plazas disponibles.');
                }

                $oportunidad->decrement('plazas_disponibles');

                return Inscripcion::create([
                    'usuario_id'     => $usuario->id,
                    'oportunidad_id' => $oportunidad->id,
                    'fecha'          => now()->toDateString(),
                    'estado'         => 'activa',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return (new InscripcionResource($inscripcion->load('oportunidad')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Cancelacion de la propia inscripcion. Una ajena devuelve 404: no se
     * confirma que exista, que es la politica documentada en la memoria.
     * Cancelar dos veces no devuelve la plaza por duplicado.
     */
    public function cancelar(Request $request, int $id): JsonResponse
    {
        $usuario = $request->user();

        try {
            $inscripcion = DB::transaction(function () use ($usuario, $id) {
                $inscripcion = Inscripcion::where('id', $id)
                    ->where('usuario_id', $usuario->id)
                    ->lockForUpdate()
                    ->first();

                if ($inscripcion === null) {
                    abort(404, 'Inscripcion no encontrada.');
                }

                if ($inscripcion->estado === 'cancelada') {
                    abort(409, 'La inscripcion ya estaba cancelada.');
                }

                $inscripcion->update(['estado' => 'cancelada']);

                Oportunidad::whereKey($inscripcion->oportunidad_id)
                    ->increment('plazas_disponibles');

                return $inscripcion;
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return (new InscripcionResource($inscripcion->fresh()->load('oportunidad')))
            ->response()
            ->setStatusCode(200);
    }
}
