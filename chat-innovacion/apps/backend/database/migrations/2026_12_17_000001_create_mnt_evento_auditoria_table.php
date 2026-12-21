<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_evento_auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('mnt_usuario')->nullOnDelete();
            $table->string('accion', 100);
            $table->string('recurso_tipo', 80);
            $table->string('recurso_id', 80)->nullable();
            $table->json('metadatos')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['usuario_id', 'created_at']);
            $table->index(['accion', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_evento_auditoria');
    }
};
