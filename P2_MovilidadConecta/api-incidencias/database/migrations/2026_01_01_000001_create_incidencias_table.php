<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias', function (Blueprint $tabla) {
            $tabla->id();
            // Identificador pactado con el servicio de Rutas, sin clave foranea:
            // son bases de datos separadas y no se acceden entre si.
            $tabla->unsignedBigInteger('ruta_id')->index();
            $tabla->string('descripcion');
            $tabla->enum('estado', ['activa', 'resuelta'])->default('activa')->index();
            $tabla->date('fecha');
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias');
    }
};
