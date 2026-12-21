<?php

namespace App\Http\Requests\Configuracion;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAparienciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Solo formatos raster seguros (se excluye SVG para evitar XSS si se sirve inline).
        return [
            'nombre_plataforma'       => ['sometimes', 'required', 'string', 'max:120'],
            'nombre_institucion'      => ['sometimes', 'required', 'string', 'max:180'],
            'login_panel_titulo'      => ['sometimes', 'required', 'string', 'max:140'],
            'login_panel_subtitulo'   => ['sometimes', 'required', 'string', 'max:300'],
            'login_form_titulo'       => ['sometimes', 'required', 'string', 'max:140'],
            'login_form_subtitulo'    => ['sometimes', 'required', 'string', 'max:300'],
            'login_boton_texto'       => ['sometimes', 'required', 'string', 'max:80'],
            'registro_form_titulo'    => ['sometimes', 'required', 'string', 'max:140'],
            'registro_form_subtitulo' => ['sometimes', 'required', 'string', 'max:300'],
            'logo_principal'          => ['sometimes', 'nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:2048'],
            'login_imagen'            => ['sometimes', 'nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:4096'],
            'eliminar_logo_principal' => ['sometimes', 'boolean'],
            'eliminar_login_imagen'   => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo_principal.mimes' => 'El logo debe ser una imagen PNG, JPG, WEBP o GIF',
            'logo_principal.max'   => 'El logo no puede superar 2 MB',
            'login_imagen.mimes'   => 'La imagen de inicio de sesión debe ser PNG, JPG, WEBP o GIF',
            'login_imagen.max'     => 'La imagen de inicio de sesión no puede superar 4 MB',
        ];
    }
}
