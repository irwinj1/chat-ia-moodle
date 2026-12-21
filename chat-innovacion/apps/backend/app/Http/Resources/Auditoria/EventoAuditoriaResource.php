<?php

namespace App\Http\Resources\Auditoria;

use App\Models\MntEventoAuditoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntEventoAuditoria
 */
class EventoAuditoriaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'usuario_id'   => $this->usuario_id,
            'accion'       => $this->accion,
            'recurso_tipo' => $this->recurso_tipo,
            'recurso_id'   => $this->recurso_id,
            'metadatos'    => $this->metadatos ?? [],
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
