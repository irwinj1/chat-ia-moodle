<?php

namespace App\Http\Resources\Grupo;

use App\Models\CtlGrupo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CtlGrupo */
class GrupoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'nombre'         => $this->nombre,
            'slug'           => $this->slug,
            'descripcion'    => $this->descripcion,
            'activo'         => $this->activo,
            'agentes_count'  => $this->agentes_count ?? ($this->relationLoaded('agentes') ? $this->agentes->count() : 0),
            'usuarios_count' => $this->usuarios_count ?? ($this->relationLoaded('usuarios') ? $this->usuarios->count() : 0),
            'agente_ids'     => $this->whenLoaded('agentes', fn () => $this->agentes->pluck('id')->values()->all()),
            'usuario_ids'    => $this->whenLoaded('usuarios', fn () => $this->usuarios->pluck('id')->values()->all()),
        ];
    }
}
