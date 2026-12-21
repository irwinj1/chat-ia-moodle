<?php

namespace App\Http\Resources\Rol;

use App\Models\CtlRol;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CtlRol
 */
class RolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'codigo'         => $this->codigo,
            'nombre'         => $this->nombre,
            'descripcion'    => $this->descripcion,
            'es_sistema'     => (bool) $this->es_sistema,
            'activo'         => (bool) $this->activo,
            'usuarios_count' => (int) ($this->usuarios_count ?? 0),
            'permisos'       => $this->whenLoaded('permisos', fn () => $this->permisos->map(fn ($p) => [
                'id'     => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'modulo' => $p->modulo,
            ])->values()->all()),
        ];
    }
}
