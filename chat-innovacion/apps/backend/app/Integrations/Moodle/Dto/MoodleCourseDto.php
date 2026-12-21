<?php

namespace App\Integrations\Moodle\Dto;

final readonly class MoodleCourseDto
{
    public function __construct(
        public int $id,
        public ?string $shortname,
        public ?string $fullname,
        public ?bool $visible,
        public ?int $startdate,
        public ?int $enddate,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeRespuesta(array $datos): self
    {
        return new self(
            id: (int) ($datos['id'] ?? 0),
            shortname: isset($datos['shortname']) ? (string) $datos['shortname'] : null,
            fullname: isset($datos['fullname']) ? (string) $datos['fullname'] : null,
            visible: isset($datos['visible']) ? (bool) $datos['visible'] : null,
            startdate: isset($datos['startdate']) ? (int) $datos['startdate'] : null,
            enddate: isset($datos['enddate']) ? (int) $datos['enddate'] : null,
        );
    }
}
