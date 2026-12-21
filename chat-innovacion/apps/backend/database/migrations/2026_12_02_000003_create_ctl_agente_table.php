<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de agentes: un agente es un prompt de sistema con parámetros de
 * inferencia y, opcionalmente, un modelo preferido.
 *
 * herramientas queda reservado para una fase posterior (ejecución de tools);
 * se crea ahora para no migrar la tabla después.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctl_agente', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('descripcion', 255);
            $table->text('prompt_sistema');
            $table->foreignId('modelo_id')->nullable()->constrained('ctl_modelo_ia')->nullOnDelete();
            $table->decimal('temperatura', 3, 2)->default(0.70);
            $table->integer('max_tokens')->nullable();
            $table->jsonb('herramientas')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctl_agente');
    }
};
