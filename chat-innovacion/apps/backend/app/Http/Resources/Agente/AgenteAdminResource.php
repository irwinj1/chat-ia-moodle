<?php

namespace App\Http\Resources\Agente;

use App\Models\CtlAgente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación completa del agente para administradores (incluye prompt, archivos y grupos).
 *
 * @mixin CtlAgente
 */
class AgenteAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $version = $this->relationLoaded('versionActiva') ? $this->versionActiva : null;

        return [
            'id'             => $this->id,
            'external_id'    => $this->external_id,
            'nombre'         => $this->nombre,
            'descripcion'    => $this->descripcion,
            'prompt_sistema' => $this->prompt_sistema,
            'modelo_id'      => $this->modelo_id,
            'temperatura'    => $this->temperatura,
            'max_tokens'     => $this->max_tokens,
            'herramientas'   => $this->herramientas ?? [],
            'archivos'       => $version->archivos ?? [],
            'version_activa' => $version?->version,
            'activo'         => $this->activo,
            'grupos'         => $this->whenLoaded('grupos', fn () => $this->grupos->map(static fn ($g): array => [
                'id'     => $g->id,
                'nombre' => $g->nombre,
                'slug'   => $g->slug,
                'activo' => $g->activo,
            ])->values()->all()),
        ];
    }
}
