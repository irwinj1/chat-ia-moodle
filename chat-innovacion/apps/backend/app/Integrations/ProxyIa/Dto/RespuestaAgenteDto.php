<?php

namespace App\Integrations\ProxyIa\Dto;

final readonly class RespuestaAgenteDto
{
    /** @param array<int, LlamadaHerramientaDto> $llamadas */
    public function __construct(
        public string $contenido,
        public array $llamadas,
        public ?UsoDto $uso = null,
        public ?string $idPeticion = null,
    ) {}
}
