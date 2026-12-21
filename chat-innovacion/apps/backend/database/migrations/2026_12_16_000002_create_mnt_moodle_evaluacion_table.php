<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mnt_moodle_evaluacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('mnt_usuario')->cascadeOnDelete();
            $table->string('instance_key', 64);
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('moodle_user_id');
            $table->integer('attempt_number');
            $table->unsignedBigInteger('submission_time_modified');
            $table->foreignId('modelo_id')->nullable()->constrained('ctl_modelo_ia')->nullOnDelete();
            $table->string('model_key', 255);
            $table->char('rubric_version', 64);
            $table->json('rubric_snapshot');
            $table->json('criteria_results')->nullable();
            $table->decimal('grade_proposed', 10, 2)->nullable();
            $table->decimal('grade_final', 10, 2)->nullable();
            $table->decimal('max_grade', 10, 2);
            $table->text('feedback')->nullable();
            $table->string('status', 20)->default('evaluating');
            $table->foreignId('approved_by')->nullable()->constrained('mnt_usuario')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('litellm_request_id', 180)->nullable();
            $table->json('moodle_result')->nullable();
            $table->string('error_code', 100)->nullable();
            $table->char('idempotency_key', 64)->unique();
            $table->timestamps();
            $table->index(['usuario_id', 'instance_key', 'assignment_id', 'submission_id'], 'moodle_eval_owner_assignment_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mnt_moodle_evaluacion');
    }
};
