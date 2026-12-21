<?php

namespace App\Http\Requests\MotorAgente;

use Illuminate\Foundation\Http\FormRequest;

class RechazarAprobacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }
}
