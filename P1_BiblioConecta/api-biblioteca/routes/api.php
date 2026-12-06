<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LibroController;
use App\Http\Controllers\Api\ReservaController;
use Illuminate\Support\Facades\Route;

// Publicas
Route::post('login', [AuthController::class, 'login']);
Route::get('libros', [LibroController::class, 'index']);

// Protegidas por token personal Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('reservas', [ReservaController::class, 'index']);
    Route::post('reservas', [ReservaController::class, 'store']);
    Route::patch('reservas/{id}/cancelar', [ReservaController::class, 'cancelar']);
});
