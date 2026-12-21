<?php

namespace App\Integrations\ProxyIa\Dto;

/**
 * Un fragmento del stream del proxy.
 *
 * El último fragmento (`fin`) trae el uso de tokens cuando el proveedor lo envía
 * (stream_options.include_usage) y no lleva texto.
 */
final readonly class FragmentoDto
{
    private function __construct(
        public string $texto,
        public bool $fin,
        public ?UsoDto $uso = null,
    ) {}

    public static function texto(string $texto): self
    {
        return new self(texto: $texto, fin: false);
    }

    public static function fin(?UsoDto $uso = null): self
    {
        return new self(texto: '', fin: true, uso: $uso);
    }
}
