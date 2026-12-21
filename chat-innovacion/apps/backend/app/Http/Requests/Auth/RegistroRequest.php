<?php

namespace App\Http\Requests\Auth;

use App\Models\MntUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro público de una cuenta.
 *
 * Permite re-enviar solicitud si un correo fue rechazado previamente; rechaza
 * duplicados si ya existe una cuenta aprobada o con solicitud pendiente.
 */
class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'email'  => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('mnt_usuario', 'email')->where(
                    fn ($query) => $query->where('estado_registro', '!=', MntUsuario::ESTADO_RECHAZADO)
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max'      => 'El nombre no puede superar :max caracteres',
            'email.required'  => 'El correo electrónico es obligatorio',
            'email.email'     => 'El correo electrónico no tiene un formato válido',
            'email.unique'    => 'Este correo electrónico ya está registrado o tiene una solicitud pendiente',
        ];
    }
}
