<?php

namespace App\Http\Resources\Rol;

use App\Models\CtlPermiso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CtlPermiso
 */
class PermisoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'codigo'      => $this->codigo,
            'nombre'      => $this->nombre,
            'modulo'      => $this->modulo,
            'descripcion' => $this->descripcion,
        ];
    }
}
