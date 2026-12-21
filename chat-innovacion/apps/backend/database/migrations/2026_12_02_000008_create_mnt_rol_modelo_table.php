<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelos que recibe todo usuario de un rol.
 *
 * Complementa `mnt_usuario_modelo`: el rol da la base que le toca a todos y la
 * asignación individual añade excepciones. El acceso de alguien es la unión de
 * las dos, nunca la intersección.
 *
 * Resuelve el caso del registro público: una cuenta nueva ya puede chatear sin
 * que un administrador la toque una por una.
 *
 * `rol` es un varchar y no una FK porque los roles son un enum en
 * `mnt_usuario.rol`, no una tabla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_rol_modelo', function (Blueprint $table) {
            $table->id();
            $table->string('rol', 20);
            $table->foreignId('modelo_id')->constrained('ctl_modelo_ia')->cascadeOnDelete();
            $table->timestamp('otorgado_en')->useCurrent();

            $table->unique(['rol', 'modelo_id']);
            $table->index('rol');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_rol_modelo');
    }
};
