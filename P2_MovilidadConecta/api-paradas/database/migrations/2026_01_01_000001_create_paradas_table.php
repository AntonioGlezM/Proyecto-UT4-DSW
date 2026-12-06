<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paradas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre');
            $tabla->string('zona', 40)->index();
            $tabla->boolean('accesible')->default(false);
            // Lista de ids de rutas. Sin clave foranea: la tabla rutas vive
            // en otra base de datos y en otro servicio.
            $tabla->json('rutas_asociadas');
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paradas');
    }
};
