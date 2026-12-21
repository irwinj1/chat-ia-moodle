<?php

namespace App\Http\Resources\Configuracion;

use App\Models\CtlConfiguracionSistema;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CtlConfiguracionSistema
 */
class AparienciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $version = $this->updated_at?->timestamp ?? 1;

        return [
            'nombre_plataforma'       => $this->nombre_plataforma,
            'nombre_institucion'      => $this->nombre_institucion,
            'login_panel_titulo'      => $this->login_panel_titulo,
            'login_panel_subtitulo'   => $this->login_panel_subtitulo,
            'login_form_titulo'       => $this->login_form_titulo,
            'login_form_subtitulo'    => $this->login_form_subtitulo,
            'login_boton_texto'       => $this->login_boton_texto,
            'registro_form_titulo'    => $this->registro_form_titulo,
            'registro_form_subtitulo' => $this->registro_form_subtitulo,
            'logo_principal_url'      => $this->logo_principal_path
                ? "/api/sistema/apariencia/imagen/logo?v={$version}"
                : null,
            'login_imagen_url'        => $this->login_imagen_path
                ? "/api/sistema/apariencia/imagen/login?v={$version}"
                : null,
            'actualizado_en'          => $this->updated_at?->toIso8601String(),
        ];
    }
}
