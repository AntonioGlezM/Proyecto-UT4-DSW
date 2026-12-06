<?php

use App\Http\Controllers\Api\RutaController;
use Illuminate\Support\Facades\Route;

// Backend autonomo: solo sus datos, sin autenticacion (el enunciado no la exige en P2).
Route::get('rutas', [RutaController::class, 'index']);
Route::get('rutas/{ruta}', [RutaController::class, 'show']);
