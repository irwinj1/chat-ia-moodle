<?php

namespace App\Http\Requests\Grupo;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre'      => ['sometimes', 'required', 'string', 'max:120'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:255'],
            'activo'      => ['sometimes', 'boolean'],
        ];
    }
}
