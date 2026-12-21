<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctl_rol', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 64)->unique();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->boolean('es_sistema')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('ctl_permiso', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('nombre', 140);
            $table->string('modulo', 60);
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('mnt_rol_permiso', function (Blueprint $table) {
            $table->foreignId('rol_id')->constrained('ctl_rol')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('ctl_permiso')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['rol_id', 'permiso_id']);
        });

        Schema::create('mnt_usuario_rol', function (Blueprint $table) {
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('rol_id')->constrained('ctl_rol')->cascadeOnDelete();
            $table->timestamp('asignado_en')->useCurrent();

            $table->primary(['usuario_id', 'rol_id']);
        });

        Schema::create('mnt_usuario_permiso', function (Blueprint $table) {
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('ctl_permiso')->cascadeOnDelete();
            $table->timestamp('asignado_en')->useCurrent();

            $table->primary(['usuario_id', 'permiso_id']);
        });

        Schema::table('mnt_usuario', function (Blueprint $table) {
            $table->string('estado_registro', 20)->default('aprobado')->after('activo');
            $table->foreignId('aprobado_por')->nullable()->after('estado_registro')->constrained('mnt_usuario')->nullOnDelete();
            $table->timestamp('aprobado_at')->nullable()->after('aprobado_por');
            $table->string('motivo_rechazo', 500)->nullable()->after('aprobado_at');

            $table->index('estado_registro', 'mnt_usuario_estado_registro_idx');
        });

        // Amplía mnt_rol_modelo.rol si en PostgreSQL tenía CHECK o longitud corta para aceptar códigos nuevos (ej. COORDINADOR_CARRERA)
        if (Schema::hasTable('mnt_rol_modelo')) {
            Schema::table('mnt_rol_modelo', function (Blueprint $table) {
                $table->string('rol', 64)->change();
            });
        }

        // Asegura que todas las cuentas ya existentes queden en estado aprobado.
        DB::table('mnt_usuario')->whereNull('estado_registro')->update(['estado_registro' => 'aprobado']);
    }

    public function down(): void
    {
        Schema::table('mnt_usuario', function (Blueprint $table) {
            $table->dropIndex('mnt_usuario_estado_registro_idx');
            $table->dropConstrainedForeignId('aprobado_por');
            $table->dropColumn(['estado_registro', 'aprobado_at', 'motivo_rechazo']);
        });

        Schema::dropIfExists('mnt_usuario_permiso');
        Schema::dropIfExists('mnt_usuario_rol');
        Schema::dropIfExists('mnt_rol_permiso');
        Schema::dropIfExists('ctl_permiso');
        Schema::dropIfExists('ctl_rol');
    }
};
