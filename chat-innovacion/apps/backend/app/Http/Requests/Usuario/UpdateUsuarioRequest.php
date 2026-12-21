<?php

namespace App\Http\Requests\Usuario;

use App\Models\MntUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'   => ['sometimes', 'required', 'string', 'max:150'],
            'email'    => [
                'sometimes', 'required', 'string', 'email', 'max:255',
                // ignore() en lugar de armar "unique:tabla,campo,{$id}": el id viene de la URL
                Rule::unique('mnt_usuario', 'email')->ignore($this->route('usuario')),
            ],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
            'rol'           => ['sometimes', Rule::in([MntUsuario::ROL_ADMIN, MntUsuario::ROL_USUARIO])],
            'activo'        => ['sometimes', 'boolean'],
            'rol_ids'       => ['sometimes', 'array'],
            'rol_ids.*'     => ['integer', 'min:1'],
            'permiso_ids'   => ['sometimes', 'array'],
            'permiso_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'   => 'El nombre es obligatorio',
            'nombre.max'        => 'El nombre no puede superar :max caracteres',
            'email.required'    => 'El correo electrónico es obligatorio',
            'email.email'       => 'El correo electrónico no tiene un formato válido',
            'email.unique'      => 'Este correo electrónico ya está registrado',
            'password.min'      => 'La contraseña debe tener al menos :min caracteres',
            'rol.in'            => 'El rol no es válido',
        ];
    }
}
