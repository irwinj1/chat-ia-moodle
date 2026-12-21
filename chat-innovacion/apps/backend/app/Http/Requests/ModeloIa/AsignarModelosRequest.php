<?php

namespace App\Http\Requests\ModeloIa;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Asigna o revoca el conjunto de modelos de un usuario (solo ADMIN).
 */
class AsignarModelosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'modelo_ids'   => ['present', 'array'],
            'modelo_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'modelo_ids.present' => 'La lista de modelos es obligatoria',
            'modelo_ids.array'   => 'La lista de modelos no es válida',
            'modelo_ids.*.integer' => 'Uno de los modelos no es válido',
        ];
    }
}
