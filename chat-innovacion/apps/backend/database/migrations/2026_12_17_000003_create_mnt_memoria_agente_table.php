<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_memoria_agente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('agente_id')->nullable()->constrained('ctl_agente')->nullOnDelete();
            $table->string('clave', 120);
            $table->text('contenido');
            $table->string('categoria', 60)->default('general');
            $table->timestamps();

            $table->unique(['usuario_id', 'agente_id', 'clave']);
            $table->index(['usuario_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_memoria_agente');
    }
};
