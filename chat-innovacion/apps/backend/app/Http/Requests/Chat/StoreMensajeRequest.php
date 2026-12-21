<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Mensaje que el usuario envía al agente.
 *
 * El tope de longitud sale de config/chat.php: sin él, un solo mensaje podría
 * agotar la ventana de contexto del modelo y disparar el costo.
 */
class StoreMensajeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contenido'  => ['required', 'string', 'max:' . config('chat.max_caracteres_mensaje')],
            'buscar_web' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'contenido.required' => 'El mensaje es obligatorio',
            'contenido.max'      => 'El mensaje no puede superar :max caracteres',
            'buscar_web.boolean' => 'El indicador de búsqueda en internet debe ser verdadero o falso',
        ];
    }
}
