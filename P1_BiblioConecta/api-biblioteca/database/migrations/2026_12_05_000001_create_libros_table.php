<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libros', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('titulo');
            $tabla->string('autor');
            $tabla->string('categoria');
            $tabla->unsignedInteger('ejemplares_disponibles')->default(0);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libros');
    }
};
