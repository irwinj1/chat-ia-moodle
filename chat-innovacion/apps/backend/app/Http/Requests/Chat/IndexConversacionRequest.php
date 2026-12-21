<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros de los listados del chat: GET /api/conversaciones?page=&per_page=
 */
class IndexConversacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page'     => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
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
        ];
    }
}
