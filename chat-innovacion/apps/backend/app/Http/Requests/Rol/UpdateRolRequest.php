<?php

namespace App\Http\Requests\Rol;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'        => ['sometimes', 'required', 'string', 'max:120'],
            'descripcion'   => ['sometimes', 'nullable', 'string', 'max:500'],
            'activo'        => ['sometimes', 'boolean'],
            'permiso_ids'   => ['sometimes', 'array'],
            'permiso_ids.*' => ['integer', 'min:1'],
        ];
    }
}
