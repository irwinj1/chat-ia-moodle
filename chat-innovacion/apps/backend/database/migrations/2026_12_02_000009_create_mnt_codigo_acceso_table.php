<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Códigos de un solo uso para entrar sin contraseña.
 *
 * Se guarda el HASH del código, no el código: quien lea la base no debe poder
 * entrar como otro. Es el mismo criterio que con las contraseñas.
 *
 * Las filas no se borran al usarse (`usado_en` las marca): sirven de rastro de
 * quién pidió entrar y cuándo. La purga la hace `codigos:purgar`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_codigo_acceso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->string('codigo_hash');
            $table->timestamp('expira_en');
            $table->timestamp('usado_en')->nullable();
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Buscar el código vigente de alguien es la consulta de cada login
            $table->index(['usuario_id', 'usado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_codigo_acceso');
    }
};
