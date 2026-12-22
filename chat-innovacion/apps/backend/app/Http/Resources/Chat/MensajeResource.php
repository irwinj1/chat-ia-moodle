<?php

namespace App\Http\Resources\Chat;

use App\Models\MntMensaje;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntMensaje
 */
class MensajeResource extends JsonResource
{
    /**
     * IMensaje { id, rol, contenido, estado, tokens_prompt,
     *            tokens_respuesta, modelo_id, creado_en }
     */
    public function toArray(Request $request): array
    {
        $adjuntos = is_array($this->archivos_adjuntos)
            ? array_values(array_map(static fn (array $item): array => [
                'nombre'               => (string) ($item['nombre'] ?? ''),
                'extension'            => (string) ($item['extension'] ?? ''),
                'mime_type'            => (string) ($item['mime_type'] ?? 'application/octet-stream'),
                'tamano_bytes'         => (int) ($item['tamano_bytes'] ?? 0),
                'caracteres_extraidos' => (int) ($item['caracteres_extraidos'] ?? 0),
                'truncado'             => (bool) ($item['truncado'] ?? false),
            ], $this->archivos_adjuntos))
            : [];

        return [
            'id'                => $this->id,
            'rol'               => $this->rol,
            'contenido'         => $this->contenido,
            'estado'            => $this->estado,
            'tokens_prompt'     => $this->tokens_prompt,
            'tokens_respuesta'  => $this->tokens_respuesta,
            'modelo_id'         => $this->modelo_id,
            'version_agente_id' => $this->version_agente_id,
            'fuentes_web'       => is_array($this->fuentes_web) ? $this->fuentes_web : [],
            'archivos_adjuntos' => $adjuntos,
            'creado_en'         => $this->created_at?->toIso8601String(),
        ];
    }
}
