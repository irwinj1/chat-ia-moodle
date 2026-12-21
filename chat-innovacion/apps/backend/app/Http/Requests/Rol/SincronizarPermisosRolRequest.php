<?php

namespace App\Http\Requests\Rol;

use Illuminate\Foundation\Http\FormRequest;

class SincronizarPermisosRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permiso_ids'   => ['present', 'array'],
            'permiso_ids.*' => ['integer', 'min:1'],
        ];
    }
}
