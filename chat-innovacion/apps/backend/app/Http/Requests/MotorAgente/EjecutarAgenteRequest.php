<?php

namespace App\Http\Requests\MotorAgente;

use Illuminate\Foundation\Http\FormRequest;

class EjecutarAgenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $max = (int) config('chat.max_caracteres_mensaje', 8000);

        return [
            'agente_id'       => ['required', 'integer', 'min:1'],
            'modelo_id'       => ['required', 'integer', 'min:1'],
            'mensaje'         => ['required', 'string', 'min:1', "max:{$max}"],
            'conversacion_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
