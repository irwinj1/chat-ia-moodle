<?php

namespace App\Integrations\Sandbox\Dto;

final readonly class ResultadoSandboxDto
{
    public function __construct(
        public int $exitCode,
        public string $stdout,
        public string $stderr,
        public bool $timedOut,
        public int $durationMs,
        public bool $truncated,
    ) {}
}
