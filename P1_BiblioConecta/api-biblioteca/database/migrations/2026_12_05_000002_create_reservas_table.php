<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $tabla->foreignId('libro_id')->constrained('libros')->restrictOnDelete();
            $tabla->date('fecha');
            $tabla->string('estado')->default('activa');   // activa | cancelada
            $tabla->timestamps();

            // Acelera la busqueda de duplicados activos.
            $tabla->index(['user_id', 'libro_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
