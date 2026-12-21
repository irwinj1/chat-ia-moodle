<?php

namespace App\Console\Commands;

use App\Services\Auth\CodigoAccesoService;
use Illuminate\Console\Command;

/**
 * Borra los códigos de acceso de más de un día.
 *
 * Se guardan un tiempo tras usarse para poder investigar un acceso raro, pero
 * no para siempre: son datos de autenticación.
 */
class PurgarCodigosCommand extends Command
{
    protected $signature = 'codigos:purgar';

    protected $description = 'Borra los códigos de acceso vencidos o ya usados';

    public function handle(CodigoAccesoService $codigos): int
    {
        $borrados = $codigos->purgar();

        $this->info("Códigos borrados: {$borrados}");

        return self::SUCCESS;
    }
}
