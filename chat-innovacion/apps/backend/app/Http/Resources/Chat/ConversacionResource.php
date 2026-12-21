<?php

namespace App\Http\Resources\Chat;

use App\Models\MntConversacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntConversacion
 */
class ConversacionResource extends JsonResource
{
    /**
     * IConversacion { id, titulo, agente_id, agente_nombre, modelo_id,
     *                 modelo_nombre, archivada, actualizada_en }
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'titulo'         => $this->titulo,
            'agente_id'      => $this->agente_id,
            'agente_nombre'  => $this->whenLoaded('agente', fn () => $this->agente->nombre),
            'modelo_id'      => $this->modelo_id,
            'modelo_nombre'  => $this->whenLoaded('modelo', fn () => $this->modelo->nombre),
            'archivada'      => $this->archivada,
            'actualizada_en' => $this->updated_at?->toIso8601String(),
        ];
    }
}
