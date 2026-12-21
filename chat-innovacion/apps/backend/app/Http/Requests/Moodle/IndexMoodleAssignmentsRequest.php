<?php

namespace App\Http\Requests\Moodle;

use Illuminate\Foundation\Http\FormRequest;

class IndexMoodleAssignmentsRequest extends FormRequest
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
        ];
    }
}
