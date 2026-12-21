<?php

namespace App\Http\Resources\Agente;

use App\Models\CtlAgente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CtlAgente
 */
class AgenteResource extends JsonResource
{
    /**
     * IAgente { id, nombre, descripcion, modelo_id, temperatura }
     *
     * prompt_sistema no se expone: es configuración interna del agente.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
            'modelo_id'   => $this->modelo_id,
            'temperatura' => $this->temperatura,
        ];
    }
}
