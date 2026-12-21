<?php

namespace App\Http\Resources\ModeloIa;

use App\Models\CtlModeloIa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CtlModeloIa
 */
class ModeloIaResource extends JsonResource
{
    /**
     * IModeloIa { id, nombre, clave_modelo, descripcion, ventana_contexto, activo }
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'nombre'           => $this->nombre,
            'clave_modelo'     => $this->clave_modelo,
            'descripcion'      => $this->descripcion,
            'ventana_contexto' => $this->ventana_contexto,
            'activo'           => $this->activo,
        ];
    }
}
