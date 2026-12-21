<?php

namespace App\Http\Requests\Grupo;

use Illuminate\Foundation\Http\FormRequest;

class SyncGrupoUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'usuario_ids'   => ['present', 'array'],
            'usuario_ids.*' => ['integer', 'distinct'],
        ];
    }
}
