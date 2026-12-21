<?php

namespace App\Http\Resources\MotorAgente;

use App\Models\MntEjecucionHerramienta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntEjecucionHerramienta
 */
class EjecucionHerramientaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'aprobacion_id'      => $this->aprobacion_id,
            'herramienta_nombre' => $this->herramienta_nombre,
            'tipo_herramienta'   => $this->tipo_herramienta,
            'argumentos'         => $this->argumentos ?? [],
            'resultado'          => $this->resultado,
            'estado'             => $this->estado,
            'duracion_ms'        => $this->duracion_ms,
            'codigo_error'       => $this->codigo_error,
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
