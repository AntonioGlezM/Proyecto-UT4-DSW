<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El enunciado pide el campo "nombre". Laravel crea "name" por defecto,
 * asi que se renombra en lugar de tocar la migracion original.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('name', 'nombre');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('nombre', 'name');
        });
    }
};
