<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oportunidades', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('titulo');
            $tabla->text('descripcion');
            $tabla->date('fecha')->index();
            $tabla->string('lugar');
            $tabla->unsignedInteger('plazas_disponibles')->default(0);
            $tabla->enum('estado', ['abierta', 'cerrada'])->default('abierta')->index();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oportunidades');
    }
};
