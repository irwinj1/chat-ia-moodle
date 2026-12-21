<?php

namespace App\Integrations\Sandbox;

use App\Integrations\Sandbox\Dto\ResultadoSandboxDto;

interface SandboxContrato
{
    public function estaHabilitado(): bool;

    public function ejecutarPython(string $codigo, int $timeoutSegundos = 10): ResultadoSandboxDto;
}
