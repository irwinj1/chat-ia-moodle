<?php

namespace App\Http\Requests\Agente;

use Illuminate\Foundation\Http\FormRequest;

class StoreAgenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'external_id'    => ['sometimes', 'nullable', 'string', 'max:120'],
            'nombre'         => ['required', 'string', 'max:150'],
            'descripcion'    => ['required', 'string', 'max:255'],
            'prompt_sistema' => ['required', 'string', 'max:100000'],
            'modelo_id'      => ['sometimes', 'nullable', 'integer', 'exists:ctl_modelo_ia,id'],
            'temperatura'    => ['sometimes', 'numeric', 'between:0,2'],
            'max_tokens'     => ['sometimes', 'nullable', 'integer', 'min:1'],
            'herramientas'   => ['sometimes', 'array'],
            'herramientas.*' => ['string', 'max:100'],
            'archivos'       => ['sometimes', 'array', 'max:20'],
            'grupo_ids'      => ['sometimes', 'array'],
            'grupo_ids.*'    => ['integer', 'distinct'],
            'activo'         => ['sometimes', 'boolean'],
        ];
    }
}
