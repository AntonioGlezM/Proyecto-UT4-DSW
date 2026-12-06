<?php

use App\Http\Controllers\Api\ActividadController;
use Illuminate\Support\Facades\Route;

// Agenda Cultural: todo publico, no recibe nunca el token de Biblioteca.
Route::get('actividades', [ActividadController::class, 'index']);
Route::get('actividades/{actividad}', [ActividadController::class, 'show']);
