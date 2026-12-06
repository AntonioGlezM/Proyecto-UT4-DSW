<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\OportunidadController;
use App\Http\Middleware\AutenticarJwt;
use App\Http\Middleware\ExigirGestor;
use Illuminate\Support\Facades\Route;

// Publicas
Route::post('auth/login', [AuthController::class, 'login']);
Route::get('oportunidades', [OportunidadController::class, 'index']);
Route::get('oportunidades/{oportunidad}', [OportunidadController::class, 'show']);

// Protegidas por JWT verificado
Route::middleware(AutenticarJwt::class)->group(function () {
    Route::get('me', [AuthController::class, 'me']);

    Route::get('inscripciones', [InscripcionController::class, 'index']);
    Route::post('inscripciones', [InscripcionController::class, 'store']);
    Route::patch('inscripciones/{id}/cancelar', [InscripcionController::class, 'cancelar'])
        ->where('id', '[0-9]+');

    // Autenticado Y con rol de gestor.
    Route::post('oportunidades', [OportunidadController::class, 'store'])
        ->middleware(ExigirGestor::class);
});
