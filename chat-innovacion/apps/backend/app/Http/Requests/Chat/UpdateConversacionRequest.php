<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConversacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo'    => ['sometimes', 'string', 'max:250'],
            'modelo_id' => ['sometimes', 'integer', 'min:1'],
            'agente_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'archivada' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.max'        => 'El título no puede superar :max caracteres',
            'modelo_id.integer' => 'El modelo no es válido',
            'agente_id.integer' => 'El asistente no es válido',
            'archivada.boolean' => 'El estado de archivado no es válido',
        ];
    }
}
