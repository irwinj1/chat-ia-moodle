<?php

namespace App\Integrations\ProxyIa\Dto;

/**
 * Un modelo tal como lo describe el proxy en GET /v1/models.
 */
final readonly class ModeloDto
{
    public function __construct(
        public string $clave,
        public ?string $propietario = null,
        public ?int $ventanaContexto = null,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public static function desdeRespuesta(array $datos): self
    {
        return new self(
            clave: (string) ($datos['id'] ?? ''),
            propietario: isset($datos['owned_by']) ? (string) $datos['owned_by'] : null,
            // El campo no es parte del estándar de OpenAI; algunos gateways lo envían
            ventanaContexto: isset($datos['context_window']) ? (int) $datos['context_window'] : null,
        );
    }
}
