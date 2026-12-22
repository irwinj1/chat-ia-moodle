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

    protected function prepareForValidation(): void
    {
        // En multipart/form-data los booleanos llegan como cadenas ('true'/'false'/'1'/'0')
        if ($this->has('buscar_web') && is_string($this->input('buscar_web'))) {
            $valor = filter_var($this->input('buscar_web'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($valor !== null) {
                $this->merge(['buscar_web' => $valor]);
            }
        }
    }

    public function rules(): array
    {
        $maxArchivos = max(1, (int) config('chat.max_archivos_por_mensaje', 5));
        $maxKb = (int) ceil(max(1024, (int) config('chat.max_archivo_bytes', 5242880)) / 1024);

        return [
            'contenido'  => ['required_without:archivos', 'nullable', 'string', 'max:' . config('chat.max_caracteres_mensaje')],
            'buscar_web' => ['sometimes', 'boolean'],
            'archivos'   => ['sometimes', 'array', "max:{$maxArchivos}"],
            'archivos.*' => ['required', 'file', "max:{$maxKb}"],
        ];
    }

    public function messages(): array
    {
        return [
            'contenido.required_without' => 'El mensaje es obligatorio',
            'contenido.max'              => 'El mensaje no puede superar :max caracteres',
            'buscar_web.boolean'         => 'El indicador de búsqueda en internet debe ser verdadero o falso',
            'archivos.array'             => 'Los archivos adjuntos deben enviarse como una lista válida',
            'archivos.max'               => 'No puedes adjuntar más de :max archivos por mensaje',
            'archivos.*.file'            => 'Cada adjunto debe ser un archivo válido',
            'archivos.*.max'             => 'Cada archivo adjunto no puede superar :max KB',
        ];
    }
}
