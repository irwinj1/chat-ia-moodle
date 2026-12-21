<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctl_configuracion_sistema', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_plataforma', 120)->default('Asistente Institucional');
            $table->string('nombre_institucion', 180)->default('Institución Educativa');
            $table->string('login_panel_titulo', 140)->default('Plataforma de Asistentes IA');
            $table->string('login_panel_subtitulo', 300)->default('Asistentes de inteligencia artificial para tu comunidad académica.');
            $table->string('login_form_titulo', 140)->default('Entra con tu correo');
            $table->string('login_form_subtitulo', 300)->default('Te enviamos un código de 6 caracteres. No necesitas contraseña.');
            $table->string('login_boton_texto', 80)->default('Enviarme el código');
            $table->string('registro_form_titulo', 140)->default('Solicita tu cuenta');
            $table->string('registro_form_subtitulo', 300)->default('Tu solicitud pasará a revisión para asignarte roles y permisos. Te avisaremos por correo cuando esté activa.');
            $table->string('logo_principal_path', 255)->nullable();
            $table->string('login_imagen_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctl_configuracion_sistema');
    }
};
