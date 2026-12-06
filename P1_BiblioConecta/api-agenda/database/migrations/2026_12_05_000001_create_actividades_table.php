<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividades', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('titulo');
            $tabla->text('descripcion');
            $tabla->date('fecha');
            $tabla->string('lugar');
            $tabla->unsignedInteger('plazas_disponibles')->default(0);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividades');
    }
};
