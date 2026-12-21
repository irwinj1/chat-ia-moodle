<?php

namespace App\Http\Requests\Agente;

use Illuminate\Foundation\Http\FormRequest;

class ImportAgenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'formato'        => ['required', 'string', 'in:json,md'],
            'contenido'      => ['required', 'string', 'max:200000'],
            'nombre_archivo' => ['sometimes', 'nullable', 'string', 'max:255'],
            'aplicar'        => ['sometimes', 'boolean'],
            'activar'        => ['sometimes', 'boolean'],
            'grupo_ids'      => ['sometimes', 'array'],
            'grupo_ids.*'    => ['integer', 'distinct'],
        ];
    }
}
