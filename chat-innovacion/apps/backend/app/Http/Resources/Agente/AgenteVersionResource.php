<?php

namespace App\Http\Resources\Agente;

use App\Models\CtlAgenteVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CtlAgenteVersion */
class AgenteVersionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'agente_id' => $this->agente_id,
            'version' => $this->version,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'prompt_sistema' => $this->prompt_sistema,
            'modelo_id' => $this->modelo_id,
            'modelo_origen' => $this->modelo_origen,
            'temperatura' => $this->temperatura,
            'max_tokens' => $this->max_tokens,
            'herramientas' => $this->herramientas ?? [],
            'archivos' => $this->archivos ?? [],
            'creado_por' => $this->creado_por,
            'publicado_at' => $this->publicado_at !== null
                ? \Illuminate\Support\Carbon::parse($this->publicado_at)->toIso8601String()
                : null,
        ];
    }
}
