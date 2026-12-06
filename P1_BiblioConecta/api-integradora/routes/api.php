<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsultaController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\ReservaController;
use Illuminate\Support\Facades\Route;

// Publicas
Route::post('login', [AuthController::class, 'login']);
Route::get('catalogo', [ConsultaController::class, 'catalogo']);
Route::get('agenda', [ConsultaController::class, 'agenda']);

// Privadas: la integradora NO valida el token, lo reenvia a Biblioteca,
// que es quien lo emitio y quien decide. No hay auth:sanctum aqui.
Route::post('logout', [AuthController::class, 'logout']);
Route::get('mi-panel', PanelController::class);
Route::post('reservas', [ReservaController::class, 'store']);
Route::patch('reservas/{id}/cancelar', [ReservaController::class, 'cancelar']);
