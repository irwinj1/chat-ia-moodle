<?php

namespace App\Integrations\ProxyIa\Dto;

/**
 * Tokens consumidos por una generación.
 */
final readonly class UsoDto
{
    public function __construct(
        public int $tokensPrompt,
        public int $tokensRespuesta,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public static function desdeRespuesta(array $datos): self
    {
        return new self(
            tokensPrompt: (int) ($datos['prompt_tokens'] ?? 0),
            tokensRespuesta: (int) ($datos['completion_tokens'] ?? 0),
        );
    }
}
