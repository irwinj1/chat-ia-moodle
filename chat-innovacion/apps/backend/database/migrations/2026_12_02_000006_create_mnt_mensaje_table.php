<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mensajes de una conversación.
 *
 * id_peticion_proxy guarda el x-litellm-call-id (o x-request-id) de la respuesta: es el
 * identificador con el que se audita o se reclama una generación ante quien
 * opera el proxy institucional.
 *
 * estado distingue una respuesta completa de una cancelada por el usuario o
 * cortada por un fallo del proxy; en los dos últimos casos el texto parcial
 * se conserva.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_mensaje', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversacion_id')->constrained('mnt_conversacion')->cascadeOnDelete();
            $table->string('rol', 20);
            $table->text('contenido');
            $table->integer('tokens_prompt')->nullable();
            $table->integer('tokens_respuesta')->nullable();
            $table->foreignId('modelo_id')->nullable()->constrained('ctl_modelo_ia')->nullOnDelete();
            $table->string('id_peticion_proxy', 100)->nullable();
            $table->string('estado', 20)->default('completo');
            $table->timestamp('created_at')->nullable();

            $table->index(['conversacion_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_mensaje');
    }
};
