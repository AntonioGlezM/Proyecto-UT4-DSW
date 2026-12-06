<?php

use App\Http\Controllers\Api\IncidenciaController;
use Illuminate\Support\Facades\Route;

Route::get('incidencias', [IncidenciaController::class, 'index']);
Route::get('incidencias/{incidencia}', [IncidenciaController::class, 'show']);
Route::post('incidencias', [IncidenciaController::class, 'store']);
Route::patch('incidencias/{incidencia}', [IncidenciaController::class, 'update']);
