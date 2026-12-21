<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El agente deja de ser obligatorio: la plataforma es un chat general.
 *
 * Una conversación sin agente usa el prompt de sistema neutro de
 * config/chat.php. Los agentes siguen existiendo como opción para quien
 * quiera un asistente especializado, pero ya no se imponen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mnt_conversacion', function (Blueprint $table) {
            $table->foreignId('agente_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('mnt_conversacion', function (Blueprint $table) {
            $table->foreignId('agente_id')->nullable(false)->change();
        });
    }
};
