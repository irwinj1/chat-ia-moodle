<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de modelos de IA disponibles en el proxy institucional.
 *
 * clave_modelo es el identificador exacto que devuelve GET /v1/models del proxy
 * y el que se envía en /v1/chat/completions. Los modelos nuevos entran inactivos:
 * un administrador decide cuáles se exponen (ver SincronizarModelosCommand).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctl_modelo_ia', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('clave_modelo', 150)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->integer('ventana_contexto')->nullable();
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctl_modelo_ia');
    }
};
