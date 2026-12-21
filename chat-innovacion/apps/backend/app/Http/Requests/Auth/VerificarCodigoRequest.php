<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerificarCodigoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'  => ['required', 'string', 'email', 'max:255'],
            'codigo' => ['required', 'string', 'size:' . (int) config('acceso.codigo.longitud')],
        ];
    }

    /** El usuario puede teclearlo en minúscula o con espacios al pegarlo */
    protected function prepareForValidation(): void
    {
        if (is_string($this->codigo)) {
            $this->merge(['codigo' => mb_strtoupper(trim($this->codigo))]);
        }
    }

    public function messages(): array
    {
        return [
            'email.required'  => 'El correo electrónico es obligatorio',
            'email.email'     => 'El correo electrónico no tiene un formato válido',
            'codigo.required' => 'El código es obligatorio',
            'codigo.size'     => 'El código tiene :size caracteres',
        ];
    }
}
