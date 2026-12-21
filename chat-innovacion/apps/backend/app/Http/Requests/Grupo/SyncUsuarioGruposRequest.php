<?php

namespace App\Http\Requests\Grupo;

use Illuminate\Foundation\Http\FormRequest;

class SyncUsuarioGruposRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'grupo_ids'   => ['present', 'array'],
            'grupo_ids.*' => ['integer', 'distinct'],
        ];
    }
}
