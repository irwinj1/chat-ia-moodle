<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctl_agente_version', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agente_id')->constrained('ctl_agente')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('nombre', 150);
            $table->string('descripcion', 255);
            $table->text('prompt_sistema');
                        $table->foreignId('modelo_id')->nullable()->constrained('ctl_modelo_ia')->nullOnDelete();
            $table->string('modelo_origen', 255)->nullable();
            $table->decimal('temperatura', 3, 2)->default(0.70);
            $table->integer('max_tokens')->nullable();
            $table->jsonb('herramientas')->nullable();
            $table->jsonb('archivos')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('mnt_usuario')->nullOnDelete();
            $table->timestamp('publicado_at')->nullable();
            $table->timestamps();

            $table->unique(['agente_id', 'version']);
            $table->index(['agente_id', 'publicado_at', 'version']);
        });

        foreach (DB::table('ctl_agente')->orderBy('id')->get() as $agente) {
            DB::table('ctl_agente_version')->insert([
                'agente_id' => $agente->id,
                'version' => 1,
                'nombre' => $agente->nombre,
                'descripcion' => $agente->descripcion,
                'prompt_sistema' => $agente->prompt_sistema,
                'modelo_id' => $agente->modelo_id,
                'temperatura' => $agente->temperatura,
                'max_tokens' => $agente->max_tokens,
                'herramientas' => $agente->herramientas,
                'archivos' => json_encode([]),
                'publicado_at' => now(),
                'created_at' => $agente->created_at,
                'updated_at' => $agente->updated_at,
            ]);
        }

        Schema::table('mnt_mensaje', function (Blueprint $table) {
            $table->foreignId('version_agente_id')
                ->nullable()
                ->after('modelo_id')
                ->constrained('ctl_agente_version')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mnt_mensaje', function (Blueprint $table) {
            $table->dropConstrainedForeignId('version_agente_id');
        });

        Schema::dropIfExists('ctl_agente_version');
    }
};
