<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_archivo_workspace', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('agente_id')->nullable()->constrained('ctl_agente')->nullOnDelete();
            $table->string('nombre_original', 200);
            $table->string('ruta_storage', 300);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('tamano_bytes');
            $table->string('sha256', 64);
            $table->text('extracto_texto')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'agente_id']);
            $table->index(['usuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_archivo_workspace');
    }
};
