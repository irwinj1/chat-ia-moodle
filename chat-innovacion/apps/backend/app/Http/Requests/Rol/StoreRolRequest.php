<?php

namespace App\Http\Requests\Rol;

use Illuminate\Foundation\Http\FormRequest;

class StoreRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'        => ['required', 'string', 'max:120'],
            'codigo'        => ['sometimes', 'nullable', 'string', 'max:64'],
            'descripcion'   => ['sometimes', 'nullable', 'string', 'max:500'],
            'activo'        => ['sometimes', 'boolean'],
            'permiso_ids'   => ['sometimes', 'array'],
            'permiso_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del rol es obligatorio',
            'nombre.max'      => 'El nombre del rol no puede superar :max caracteres',
        ];
    }
}
