<?php

namespace App\Http\Resources\MotorAgente;

use App\Models\MntAprobacionEjecucion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntAprobacionEjecucion
 */
class AprobacionEjecucionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'ejecucion_id'       => $this->ejecucion_id,
            'herramienta_nombre' => $this->herramienta_nombre,
            'resumen'            => $this->resumen,
            'argumentos'         => $this->argumentos ?? [],
            'estado'             => $this->estado,
            'motivo_rechazo'     => $this->motivo_rechazo,
            'resultado'          => $this->resultado,
            'resuelto_at'        => $this->resuelto_at?->toIso8601String(),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
