<?php

namespace App\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado paginado: GET /api/usuarios?page=&per_page=&search=
 */
class IndexUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page'            => ['sometimes', 'integer', 'min:1'],
            // Tope por página: sin él, ?per_page=100000 devuelve la tabla completa
            'per_page'        => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'estado_registro' => ['sometimes', 'nullable', 'string', 'in:pendiente,aprobado,rechazado'],
        ];
    }

    public function messages(): array
    {
        return [
            'page.integer'     => 'La página debe ser un número entero',
            'page.min'         => 'La página debe ser mayor o igual a :min',
            'per_page.integer' => 'La cantidad por página debe ser un número entero',
            'per_page.min'     => 'La cantidad por página debe ser mayor o igual a :min',
            'per_page.max'     => 'La cantidad por página no puede superar :max',
            'search.string'    => 'La búsqueda debe ser texto',
            'search.max'       => 'La búsqueda no puede superar :max caracteres',
        ];
    }
}
