<?php

use App\Http\Controllers\Api\ActividadController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\PerfilController;
use Illuminate\Support\Facades\Route;

// Publicas
Route::post('login', [AuthController::class, 'login']);
Route::get('actividades', [ActividadController::class, 'index']);
Route::get('actividades/{id}', [ActividadController::class, 'show'])->where('id', '[0-9]+');

/*
 | Privadas: la integradora NO verifica el JWT. No tiene la clave de firma
 | y no podria hacerlo. Reenvia el token a Voluntariado, que lo emitio y
 | es quien decide.
 */
Route::get('mi-perfil', [PerfilController::class, 'perfil']);
Route::get('mis-actividades', [PerfilController::class, 'misActividades']);
Route::post('inscripciones', [InscripcionController::class, 'store']);
Route::patch('inscripciones/{id}/cancelar', [InscripcionController::class, 'cancelar'])
    ->where('id', '[0-9]+');
Route::post('actividades', [ActividadController::class, 'store']);
