<?php

namespace App\Http\Requests\Moodle;

use Illuminate\Foundation\Http\FormRequest;

class IndexMoodleCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instance_key' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
        ];
    }
}
