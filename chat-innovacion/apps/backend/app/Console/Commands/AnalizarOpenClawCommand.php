<?php

namespace App\Console\Commands;

use App\Services\Agente\OpenClawAnalyzer;
use Illuminate\Console\Command;
use InvalidArgumentException;
use JsonException;

/** Produce un inventario de solo lectura y nunca importa ni ejecuta contenido. */
class AnalizarOpenClawCommand extends Command
{
    protected $signature = 'agents:analyze-openclaw
                            {--config= : Ruta al openclaw.json saneado}
                            {--guidance= : Directorio agent-guidance (opcional)}
                            {--projects= : Directorio projects (opcional)}';

    protected $description = 'Inventaría agentes OpenClaw sin importar secretos ni ejecutar código';

    public function handle(OpenClawAnalyzer $analizador): int
    {
        $config = $this->option('config');

        if (! is_string($config) || trim($config) === '') {
            $this->error('Debes indicar --config con la ruta al openclaw.json saneado');

            return self::FAILURE;
        }

        try {
            $informe = $analizador->analizar(
                $config,
                $this->rutaOpcional($this->option('guidance')),
                $this->rutaOpcional($this->option('projects')),
            );
            $json = json_encode($informe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException|JsonException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line($json);

        return self::SUCCESS;
    }

    private function rutaOpcional(mixed $ruta): ?string
    {
        return is_string($ruta) && trim($ruta) !== '' ? $ruta : null;
    }
}
