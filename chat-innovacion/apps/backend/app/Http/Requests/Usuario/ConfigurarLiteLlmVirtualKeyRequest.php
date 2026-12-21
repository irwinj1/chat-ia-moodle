<?php

namespace App\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;

class ConfigurarLiteLlmVirtualKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'virtual_key' => ['present', 'nullable', 'string', 'max:512'],
            'validar'     => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'virtual_key.present' => 'El campo de la clave es obligatorio',
            'virtual_key.max'     => 'La clave no puede superar :max caracteres',
        ];
    }
}
