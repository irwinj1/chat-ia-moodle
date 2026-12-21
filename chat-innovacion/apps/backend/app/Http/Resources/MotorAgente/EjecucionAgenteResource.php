<?php

namespace App\Http\Resources\MotorAgente;

use App\Models\MntEjecucionAgente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntEjecucionAgente
 */
class EjecucionAgenteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'conversacion_id'      => $this->conversacion_id,
            'agente_id'            => $this->agente_id,
            'agente_nombre'        => $this->whenLoaded('agente', fn () => $this->agente?->nombre),
            'version_agente_id'    => $this->version_agente_id,
            'modelo_id'            => $this->modelo_id,
            'modelo_nombre'        => $this->whenLoaded('modelo', fn () => $this->modelo?->nombre),
            'estado'               => $this->estado,
            'mensaje_entrada'      => $this->mensaje_entrada,
            'respuesta_final'      => $this->respuesta_final,
            'iteraciones'          => $this->iteraciones,
            'llamadas_herramienta' => $this->llamadas_herramienta,
            'tokens_prompt'        => $this->tokens_prompt,
            'tokens_respuesta'     => $this->tokens_respuesta,
            'codigo_error'         => $this->codigo_error,
            'iniciado_at'          => $this->iniciado_at?->toIso8601String(),
            'finalizado_at'        => $this->finalizado_at?->toIso8601String(),
            'pasos'                => EjecucionHerramientaResource::collection($this->whenLoaded('pasos')),
            'aprobaciones'         => AprobacionEjecucionResource::collection($this->whenLoaded('aprobaciones')),
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }
}
