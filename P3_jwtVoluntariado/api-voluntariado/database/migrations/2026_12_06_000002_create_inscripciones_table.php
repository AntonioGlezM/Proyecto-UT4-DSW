<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscripciones', function (Blueprint $tabla) {
            $tabla->id();
            // constrained() con el nombre de tabla explicito: el pluralizador
            // de Laravel no acierta con "oportunidad".
            $tabla->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $tabla->foreignId('oportunidad_id')->constrained('oportunidades')->restrictOnDelete();
            $tabla->date('fecha');
            $tabla->enum('estado', ['activa', 'cancelada'])->default('activa')->index();
            $tabla->timestamps();

            $tabla->index(['usuario_id', 'oportunidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscripciones');
    }
};
