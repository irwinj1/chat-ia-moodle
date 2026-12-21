<?php

namespace App\Http\Requests\Moodle;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMoodleGradeEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'grade_final' => ['sometimes', 'numeric', 'min:0'],
            'feedback'    => ['sometimes', 'string', 'min:1', 'max:5000'],
        ];
    }
}
