<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hilo de conversación de un usuario con un agente.
 *
 * El modelo se guarda a nivel de conversación (el que se usa por defecto) y
 * también en cada mensaje, porque puede cambiarse a mitad del hilo.
 * El índice (usuario_id, updated_at) sirve a la barra lateral, que es el
 * acceso más frecuente de la aplicación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_conversacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('agente_id')->constrained('ctl_agente')->restrictOnDelete();
            $table->foreignId('modelo_id')->constrained('ctl_modelo_ia')->restrictOnDelete();
            $table->string('titulo', 255);
            $table->boolean('archivada')->default(false);
            $table->timestamps();

            $table->index(['usuario_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_conversacion');
    }
};
