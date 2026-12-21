<?php

namespace App\Http\Requests\Grupo;

use Illuminate\Foundation\Http\FormRequest;

class SyncGrupoAgentesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'agente_ids'   => ['present', 'array'],
            'agente_ids.*' => ['integer', 'distinct'],
        ];
    }
}
