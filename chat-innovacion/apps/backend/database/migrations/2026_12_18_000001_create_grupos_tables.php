<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctl_grupo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('slug', 120)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('mnt_usuario_grupo', function (Blueprint $table) {
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('grupo_id')->constrained('ctl_grupo')->cascadeOnDelete();
            $table->timestamp('asignado_en')->nullable();

            $table->primary(['usuario_id', 'grupo_id']);
            $table->index('grupo_id');
        });

        Schema::create('mnt_grupo_agente', function (Blueprint $table) {
            $table->foreignId('grupo_id')->constrained('ctl_grupo')->cascadeOnDelete();
            $table->foreignId('agente_id')->constrained('ctl_agente')->cascadeOnDelete();
            $table->timestamp('asignado_en')->nullable();

            $table->primary(['grupo_id', 'agente_id']);
            $table->index('agente_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_grupo_agente');
        Schema::dropIfExists('mnt_usuario_grupo');
        Schema::dropIfExists('ctl_grupo');
    }
};
