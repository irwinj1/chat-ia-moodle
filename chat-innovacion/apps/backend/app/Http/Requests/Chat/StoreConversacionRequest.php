<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El agente es opcional: esta es una plataforma de chat general y sin
     * agente se usa el prompt neutro de config/chat.php.
     */
    public function rules(): array
    {
        return [
            'agente_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'modelo_id' => ['required', 'integer', 'min:1'],
            'titulo'    => ['sometimes', 'nullable', 'string', 'max:250'],
        ];
    }

    public function messages(): array
    {
        return [
            'agente_id.integer'  => 'El agente no es válido',
            'modelo_id.required' => 'El modelo es obligatorio',
            'modelo_id.integer'  => 'El modelo no es válido',
            'titulo.max'         => 'El título no puede superar :max caracteres',
        ];
    }
}
