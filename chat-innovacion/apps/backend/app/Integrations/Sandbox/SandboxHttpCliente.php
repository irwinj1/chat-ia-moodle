<?php

namespace App\Integrations\Sandbox;

use App\Exceptions\ApiException;
use App\Integrations\Sandbox\Dto\ResultadoSandboxDto;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Cliente HTTP del microservicio Sandbox aislado (herramientas Tipo C).
 * Nunca expone ni ejecuta procesos directamente en el contenedor Laravel.
 */
class SandboxHttpCliente implements SandboxContrato
{
    public function __construct(
        private readonly bool $habilitado,
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly int $timeout,
    ) {}

    public function estaHabilitado(): bool
    {
        return $this->habilitado;
    }

    public function ejecutarPython(string $codigo, int $timeoutSegundos = 10): ResultadoSandboxDto
    {
        if (! $this->habilitado) {
            throw new ApiException('El servicio de sandbox está deshabilitado en este entorno', 503, 'SANDBOX_DESHABILITADO');
        }

        $timeoutEfectivo = max(1, min($timeoutSegundos, $this->timeout, 30));

        try {
            $peticion = Http::acceptJson()
                ->withOptions(['allow_redirects' => false])
                ->connectTimeout(5)
                ->timeout($timeoutEfectivo + 5);

            if ($this->token !== '') {
                $peticion = $peticion->withHeaders(['X-Sandbox-Token' => $this->token]);
            }

            $respuesta = $peticion->post(rtrim($this->baseUrl, '/') . '/execute', [
                'language' => 'python',
                'code'     => $codigo,
                'timeout'  => $timeoutEfectivo,
            ]);
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con el servicio de sandbox', 502, 'SANDBOX_NO_DISPONIBLE');
        }

        if (! $respuesta->successful()) {
            throw new ApiException('El servicio de sandbox rechazó la ejecución', 502, 'SANDBOX_ERROR');
        }

        $datos = $respuesta->json();

        if (! is_array($datos)) {
            throw new ApiException('El servicio de sandbox devolvió una respuesta inválida', 502, 'SANDBOX_RESPUESTA_INVALIDA');
        }

        return new ResultadoSandboxDto(
            exitCode: (int) ($datos['exit_code'] ?? 1),
            stdout: (string) ($datos['stdout'] ?? ''),
            stderr: (string) ($datos['stderr'] ?? ''),
            timedOut: (bool) ($datos['timed_out'] ?? false),
            durationMs: (int) ($datos['duration_ms'] ?? 0),
            truncated: (bool) ($datos['truncated'] ?? false),
        );
    }
}
