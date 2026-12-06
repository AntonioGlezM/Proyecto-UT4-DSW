<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El enunciado pide "nombre" y un rol. Laravel crea "name" y ningun rol.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->renameColumn('name', 'nombre');
        });

        Schema::table('users', function (Blueprint $tabla) {
            $tabla->enum('rol', ['usuario', 'gestor'])->default('usuario')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->dropColumn('rol');
            $tabla->renameColumn('nombre', 'name');
        });
    }
};
