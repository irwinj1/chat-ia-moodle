<?php

namespace App\Http\Resources\Workspace;

use App\Models\MntMemoriaAgente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntMemoriaAgente
 */
class MemoriaAgenteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'agente_id'  => $this->agente_id,
            'clave'      => $this->clave,
            'contenido'  => $this->contenido,
            'categoria'  => $this->categoria,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
