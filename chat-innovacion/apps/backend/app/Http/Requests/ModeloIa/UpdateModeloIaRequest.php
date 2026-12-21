<?php

namespace App\Http\Requests\ModeloIa;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Habilita o deshabilita un modelo del catálogo (solo ADMIN).
 */
class UpdateModeloIaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'activo' => ['sometimes', 'boolean'],
            'nombre' => ['sometimes', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'activo.boolean' => 'El estado del modelo no es válido',
            'nombre.max'     => 'El nombre no puede superar :max caracteres',
        ];
    }
}
