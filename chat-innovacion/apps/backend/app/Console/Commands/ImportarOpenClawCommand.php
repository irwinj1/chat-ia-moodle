<?php

namespace App\Console\Commands;

use App\Services\Agente\OpenClawImportService;
use Illuminate\Console\Command;
use InvalidArgumentException;
use JsonException;

/** Dry-run por defecto; la escritura requiere el opt-in explícito --apply. */
class ImportarOpenClawCommand extends Command
{
    protected $signature = 'agents:import-openclaw
                            {--config= : Ruta al openclaw.json saneado}
                            {--apply : Importa agentes; sin esta opción solo calcula el plan}';

    protected $description = 'Previsualiza o importa agentes OpenClaw sin ejecutar comandos ni revelar credenciales';

    public function handle(OpenClawImportService $importador): int
    {
        $config = $this->option('config');

        if (! is_string($config) || trim($config) === '') {
            $this->error('Debes indicar --config con la ruta al openclaw.json saneado');

            return self::FAILURE;
        }

        try {
            $informe = $importador->importar($config, (bool) $this->option('apply'));
            $json = json_encode($informe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException|JsonException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line($json);

        return self::SUCCESS;
    }
}
