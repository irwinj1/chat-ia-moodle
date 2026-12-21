<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_moodle_conexion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->string('instance_key', 64);
            $table->unsignedBigInteger('moodle_user_id');
            $table->string('username', 100);
            $table->string('fullname', 255);
            $table->text('token_encrypted');
            $table->string('status', 20)->default('active');
            $table->timestamp('last_validated_at')->nullable();
            $table->timestamps();

            $table->unique(['usuario_id', 'instance_key']);
            $table->index(['instance_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_moodle_conexion');
    }
};
