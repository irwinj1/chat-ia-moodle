<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_moodle_operacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->string('instance_key', 64);
            $table->string('operation_type', 40);
            $table->char('idempotency_key', 64)->unique();
            $table->jsonb('payload');
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('mnt_usuario')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->jsonb('result')->nullable();
            $table->string('error_code', 80)->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_moodle_operacion');
    }
};
