<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class GuardarMemoriaAgenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'clave'     => ['required', 'string', 'max:120'],
            'contenido' => ['required', 'string', 'max:4000'],
            'agente_id' => ['nullable', 'integer', 'min:1'],
            'categoria' => ['nullable', 'string', 'max:60'],
        ];
    }
}
