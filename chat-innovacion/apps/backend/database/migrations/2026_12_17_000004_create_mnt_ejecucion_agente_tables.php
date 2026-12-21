<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_ejecucion_agente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('conversacion_id')->nullable()->constrained('mnt_conversacion')->nullOnDelete();
            $table->foreignId('agente_id')->constrained('ctl_agente')->cascadeOnDelete();
            $table->foreignId('version_agente_id')->nullable()->constrained('ctl_agente_version')->nullOnDelete();
            $table->foreignId('modelo_id')->constrained('ctl_modelo_ia')->cascadeOnDelete();
            $table->string('estado', 40)->default('pendiente');
            $table->text('mensaje_entrada');
            $table->longText('respuesta_final')->nullable();
            $table->json('mensajes_contexto')->nullable();
            $table->unsignedInteger('iteraciones')->default(0);
            $table->unsignedInteger('llamadas_herramienta')->default(0);
            $table->unsignedInteger('tokens_prompt')->default(0);
            $table->unsignedInteger('tokens_respuesta')->default(0);
            $table->string('id_peticion_proxy', 120)->nullable();
            $table->string('codigo_error', 80)->nullable();
            $table->timestamp('iniciado_at')->nullable();
            $table->timestamp('finalizado_at')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'created_at']);
            $table->index(['usuario_id', 'estado']);
        });

        Schema::create('mnt_aprobacion_ejecucion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('ejecucion_id')->constrained('mnt_ejecucion_agente')->cascadeOnDelete();
            $table->string('herramienta_nombre', 100);
            $table->string('tool_call_id', 120);
            $table->string('resumen', 255);
            $table->json('argumentos');
            $table->string('estado', 30)->default('pendiente');
            $table->foreignId('resuelto_por')->nullable()->constrained('mnt_usuario')->nullOnDelete();
            $table->timestamp('resuelto_at')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->json('resultado')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'estado']);
            $table->index(['ejecucion_id', 'estado']);
        });

        Schema::create('mnt_ejecucion_herramienta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ejecucion_id')->constrained('mnt_ejecucion_agente')->cascadeOnDelete();
            $table->foreignId('aprobacion_id')->nullable()->constrained('mnt_aprobacion_ejecucion')->nullOnDelete();
            $table->string('tool_call_id', 120)->nullable();
            $table->string('herramienta_nombre', 100);
            $table->string('tipo_herramienta', 30);
            $table->json('argumentos')->nullable();
            $table->json('resultado')->nullable();
            $table->string('estado', 40);
            $table->unsignedInteger('duracion_ms')->default(0);
            $table->string('codigo_error', 80)->nullable();
            $table->timestamps();

            $table->index(['ejecucion_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_ejecucion_herramienta');
        Schema::dropIfExists('mnt_aprobacion_ejecucion');
        Schema::dropIfExists('mnt_ejecucion_agente');
    }
};
