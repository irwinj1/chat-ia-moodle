<?php

namespace App\Integrations\Moodle\Dto;

final readonly class MoodleAssignmentDto
{
    public function __construct(
        public int $id,
        public int $courseId,
        public string $name,
        public string $intro,
        public int $dueDate,
        public float $maxGrade,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeRespuesta(array $datos, int $courseId): self
    {
        return new self(
            id: (int) ($datos['id'] ?? 0),
            courseId: $courseId,
            name: trim((string) ($datos['name'] ?? '')),
            intro: trim(strip_tags((string) ($datos['intro'] ?? ''))),
            dueDate: (int) ($datos['duedate'] ?? 0),
            maxGrade: (float) ($datos['grade'] ?? 0),
        );
    }
}
