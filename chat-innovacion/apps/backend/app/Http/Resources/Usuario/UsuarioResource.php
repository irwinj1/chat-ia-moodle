<?php

namespace App\Http\Resources\Usuario;

use App\Models\MntUsuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntUsuario
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'nombre'          => $this->nombre,
            'email'           => $this->email,
            'rol'             => $this->rol,
            'activo'          => (bool) $this->activo,
            'estado_registro' => $this->estado_registro ?? MntUsuario::ESTADO_APROBADO,
            'aprobado_at'     => $this->aprobado_at?->toIso8601String(),
            'motivo_rechazo'  => $this->motivo_rechazo,
            'creado_en'       => $this->created_at?->toIso8601String(),
            'roles'           => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($r) => [
                'id'     => $r->id,
                'codigo' => $r->codigo,
                'nombre' => $r->nombre,
                'activo' => (bool) $r->activo,
            ])->values()->all()),
            'permisos_directos' => $this->whenLoaded('permisosDirectos', fn () => $this->permisosDirectos->map(fn ($p) => [
                'id'     => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'modulo' => $p->modulo,
            ])->values()->all()),
        ];
    }
}
