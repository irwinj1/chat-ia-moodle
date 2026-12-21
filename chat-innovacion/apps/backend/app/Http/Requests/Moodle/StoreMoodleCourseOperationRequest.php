<?php

namespace App\Http\Requests\Moodle;

use Illuminate\Foundation\Http\FormRequest;

class StoreMoodleCourseOperationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instance_key' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'fullname' => ['required', 'string', 'max:255'],
            'shortname' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'category_id' => ['required', 'integer', 'min:1'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'visible' => ['sometimes', 'boolean'],
            'format' => ['sometimes', 'string', 'in:topics,weeks,social,singleactivity'],
        ];
    }
}
