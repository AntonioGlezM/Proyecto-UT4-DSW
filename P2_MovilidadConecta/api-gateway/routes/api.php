<?php

use App\Http\Controllers\Api\EstadoController;
use App\Http\Controllers\Api\PasarelaController;
use Illuminate\Support\Facades\Route;

// Propias de la pasarela: no se reenvian a ningun backend.
Route::get('health', [EstadoController::class, 'salud']);
Route::get('servicios/estado', [EstadoController::class, 'servicios']);

/*
 | Reenvio. El cliente solo puede nombrar un recurso (minusculas y guiones)
 | y un id numerico: no hay forma de colar una URL, un esquema ni un host.
 | Cualquier otra combinacion no llega siquiera al controlador.
 */
Route::any('{recurso}/{id?}', PasarelaController::class)
    ->where('recurso', '[a-z][a-z-]{1,30}')
    ->where('id', '[0-9]{1,12}')
    ->middleware('throttle:pasarela');

// Todo lo que no encaje: 404 en JSON, sin traza y sin peticion saliente.
Route::fallback(fn () => response()->json(
    ['message' => 'Recurso no disponible en la pasarela.'], 404
));
