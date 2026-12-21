<?php

namespace App\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;

class AprobarSolicitudUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rol_ids'       => ['required', 'array', 'min:1'],
            'rol_ids.*'     => ['integer', 'min:1'],
            'permiso_ids'   => ['sometimes', 'array'],
            'permiso_ids.*' => ['integer', 'min:1'],
            'modelo_ids'    => ['sometimes', 'array'],
            'modelo_ids.*'  => ['integer', 'min:1'],
            'grupo_ids'     => ['sometimes', 'array'],
            'grupo_ids.*'   => ['integer', 'min:1'],
            'virtual_key'   => ['sometimes', 'nullable', 'string', 'max:512'],
        ];
    }

    public function messages(): array
    {
        return [
            'rol_ids.required' => 'Debes asignar al menos un rol para aprobar la cuenta',
            'rol_ids.min'      => 'Debes asignar al menos un rol para aprobar la cuenta',
        ];
    }
}
