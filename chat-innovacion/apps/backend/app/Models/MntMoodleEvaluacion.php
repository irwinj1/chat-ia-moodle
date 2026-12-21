<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MntMoodleEvaluacion extends Model
{
    public const STATUS_EVALUATING = 'evaluating';

    public const STATUS_PENDING = 'pending';

    public const STATUS_MODIFIED = 'modified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_PUBLISHING = 'publishing';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_FAILED = 'failed';

    protected $table = 'mnt_moodle_evaluacion';

    protected $fillable = [
        'usuario_id',
        'instance_key',
        'course_id',
        'assignment_id',
        'submission_id',
        'moodle_user_id',
        'attempt_number',
        'submission_time_modified',
        'modelo_id',
        'model_key',
        'rubric_version',
        'rubric_snapshot',
        'criteria_results',
        'grade_proposed',
        'grade_final',
        'max_grade',
        'feedback',
        'status',
        'approved_by',
        'approved_at',
        'published_at',
        'litellm_request_id',
        'moodle_result',
        'error_code',
        'idempotency_key',
    ];

    protected $hidden = [
        'idempotency_key',
        'litellm_request_id',
    ];

    protected function casts(): array
    {
        return [
            'rubric_snapshot' => 'array',
            'criteria_results' => 'array',
            'moodle_result' => 'array',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
