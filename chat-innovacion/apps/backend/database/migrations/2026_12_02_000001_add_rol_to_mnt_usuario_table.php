<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rol y estado de la cuenta en mnt_usuario.
 *
 * El rol decide el acceso a la administración y, para ADMIN, el acceso a todos
 * los modelos activos sin asignación explícita (ver ModeloIaService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mnt_usuario', function (Blueprint $table) {
            $table->string('rol', 20)->default('USUARIO')->after('password');
            $table->boolean('activo')->default(true)->after('rol');
        });
    }

    public function down(): void
    {
        Schema::table('mnt_usuario', function (Blueprint $table) {
            $table->dropColumn(['rol', 'activo']);
        });
    }
};
