<?php

namespace App\Http\Requests\Grupo;

use Illuminate\Foundation\Http\FormRequest;

class StoreGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre'      => ['required', 'string', 'max:120'],
            'slug'        => ['sometimes', 'nullable', 'string', 'max:120'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:255'],
            'activo'      => ['sometimes', 'boolean'],
        ];
    }
}
