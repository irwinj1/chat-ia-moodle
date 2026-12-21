<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asignación explícita de modelos a un usuario (RF-03).
 *
 * Un ADMIN no necesita filas aquí: ve todos los modelos activos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_usuario_modelo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('modelo_id')->constrained('ctl_modelo_ia')->cascadeOnDelete();
            $table->timestamp('otorgado_en')->useCurrent();

            $table->unique(['usuario_id', 'modelo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_usuario_modelo');
    }
};
