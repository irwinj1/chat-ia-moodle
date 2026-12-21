<?php

namespace App\Http\Resources\Workspace;

use App\Models\MntArchivoWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MntArchivoWorkspace
 */
class ArchivoWorkspaceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'agente_id'       => $this->agente_id,
            'nombre_original' => $this->nombre_original,
            'mime_type'       => $this->mime_type,
            'tamano_bytes'    => $this->tamano_bytes,
            'sha256'          => $this->sha256,
            'tiene_texto'     => $this->extracto_texto !== null && $this->extracto_texto !== '',
            'created_at'      => $this->created_at?->toIso8601String(),
        ];
    }
}
