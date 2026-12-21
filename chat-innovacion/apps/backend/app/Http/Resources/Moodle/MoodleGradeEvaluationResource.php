<?php

namespace App\Http\Resources\Moodle;

use App\Models\MntMoodleEvaluacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MntMoodleEvaluacion */
class MoodleGradeEvaluationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'instance_key' => $this->instance_key,
            'course_id' => $this->course_id,
            'assignment_id' => $this->assignment_id,
            'submission_id' => $this->submission_id,
            'moodle_user_id' => $this->moodle_user_id,
            'attempt_number' => $this->attempt_number,
            'model' => $this->model_key,
            'rubric_version' => $this->rubric_version,
            'rubric_snapshot' => $this->rubric_snapshot,
            'criteria_results' => $this->criteria_results,
            'grade_proposed' => $this->grade_proposed,
            'grade_final' => $this->grade_final,
            'max_grade' => $this->max_grade,
            'feedback' => $this->feedback,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'published_at' => $this->published_at,
            'error_code' => $this->error_code,
        ];
    }
}
