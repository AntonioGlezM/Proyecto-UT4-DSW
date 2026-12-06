<?php

use App\Http\Controllers\Api\ParadaController;
use Illuminate\Support\Facades\Route;

Route::get('paradas', [ParadaController::class, 'index']);
Route::get('paradas/{parada}', [ParadaController::class, 'show']);
