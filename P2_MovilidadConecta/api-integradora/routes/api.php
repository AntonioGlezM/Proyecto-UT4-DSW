<?php

use App\Http\Controllers\Api\DetalleRutaController;
use App\Http\Controllers\Api\IncidenciaController;
use App\Http\Controllers\Api\MovilidadController;
use Illuminate\Support\Facades\Route;

// Todas pasan por la pasarela. Aqui no hay ninguna URL de backend.
Route::get('movilidad', MovilidadController::class);
Route::get('rutas/{id}/detalle', DetalleRutaController::class)->where('id', '[0-9]+');
Route::get('incidencias-activas', [IncidenciaController::class, 'activas']);
Route::post('incidencias', [IncidenciaController::class, 'store']);
Route::patch('incidencias/{id}', [IncidenciaController::class, 'update'])->where('id', '[0-9]+');
