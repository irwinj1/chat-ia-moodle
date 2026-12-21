<?php

namespace App\Http\Requests\Moodle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMoodleGradeEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instance_key' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'course_id' => ['required', 'integer', 'min:1'],
            'assignment_id' => ['required', 'integer', 'min:1'],
            'submission_id' => ['required', 'integer', 'min:1'],
            'model_id' => ['required', 'integer', Rule::exists('ctl_modelo_ia', 'id')],
            'criteria' => ['required', 'array', 'min:1', 'max:20'],
            'criteria.*.id' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/', 'distinct'],
            'criteria.*.description' => ['required', 'string', 'max:1500'],
            'criteria.*.max_points' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ];
    }
}
