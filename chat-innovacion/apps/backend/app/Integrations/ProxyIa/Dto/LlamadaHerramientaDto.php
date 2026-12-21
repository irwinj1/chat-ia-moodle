<?php

namespace App\Integrations\ProxyIa\Dto;

final readonly class LlamadaHerramientaDto
{
    /** @param array<string, mixed> $argumentos */
    public function __construct(
        public string $id,
        public string $nombre,
        public array $argumentos,
    ) {}
}
