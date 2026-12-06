<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservaRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Libro;
use App\Models\Reserva;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservaController extends Controller
{
    /** Solo las reservas del portador del token. */
    public function index(Request $request)
    {
        $reservas = $request->user()
            ->reservas()
            ->with('libro')
            ->orderByDesc('id')
            ->get();

        return ReservaResource::collection($reservas);
    }

    /** Crea una reserva propia descontando existencias de forma atomica. */
    public function store(StoreReservaRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $libroId = (int) $request->validated()['libro_id'];

        try {
            $reserva = DB::transaction(function () use ($usuario, $libroId) {
                // lockForUpdate evita que dos peticiones simultaneas
                // reserven el ultimo ejemplar a la vez.
                $libro = Libro::lockForUpdate()->findOrFail($libroId);

                $duplicada = Reserva::where('user_id', $usuario->id)
                    ->where('libro_id', $libro->id)
                    ->where('estado', 'activa')
                    ->exists();

                if ($duplicada) {
                    abort(409, 'Ya existe una reserva activa para ese libro.');
                }

                if ($libro->ejemplares_disponibles < 1) {
                    abort(409, 'No quedan ejemplares disponibles.');
                }

                $libro->decrement('ejemplares_disponibles');

                return Reserva::create([
                    'user_id'  => $usuario->id,
                    'libro_id' => $libro->id,
                    'fecha'    => now()->toDateString(),
                    'estado'   => 'activa',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return (new ReservaResource($reserva->load('libro')))
            ->response()
            ->setStatusCode(201);
    }

    /** Cancela una reserva propia y restaura existencias una sola vez. */
    public function cancelar(Request $request, int $id): JsonResponse
    {
        $usuario = $request->user();

        $reserva = Reserva::where('id', $id)->first();

        // Politica documentada: una reserva ajena se trata como inexistente.
        if (! $reserva || $reserva->user_id !== $usuario->id) {
            return response()->json(['message' => 'Reserva no encontrada.'], 404);
        }

        if ($reserva->estado === 'cancelada') {
            return response()->json(['message' => 'La reserva ya estaba cancelada.'], 409);
        }

        DB::transaction(function () use ($reserva) {
            $reserva->update(['estado' => 'cancelada']);
            Libro::whereKey($reserva->libro_id)->increment('ejemplares_disponibles');
        });

        return response()->json([
            'message' => 'Reserva cancelada.',
            'reserva' => new ReservaResource($reserva->fresh()->load('libro')),
        ], 200);
    }
}
