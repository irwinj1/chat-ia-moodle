<?php

namespace App\Integrations\Moodle\Dto;

final readonly class MoodleCategoryDto
{
    public function __construct(
        public int $id,
        public string $name,
        public ?int $parent,
        public ?string $idnumber,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeRespuesta(array $datos): self
    {
        return new self(
            id: (int) ($datos['id'] ?? 0),
            name: (string) ($datos['name'] ?? ''),
            parent: isset($datos['parent']) ? (int) $datos['parent'] : null,
            idnumber: isset($datos['idnumber']) ? (string) $datos['idnumber'] : null,
        );
    }
}
