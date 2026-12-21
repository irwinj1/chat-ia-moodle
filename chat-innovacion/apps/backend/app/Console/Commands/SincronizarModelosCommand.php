<?php

namespace App\Console\Commands;

use App\Services\ModeloIa\ModeloIaService;
use Illuminate\Console\Command;

/**
 * Sincroniza el catálogo de modelos con lo que expone el proxy institucional.
 *
 * Se agenda en routes/console.php y también puede ejecutarse a mano. Por
 * defecto los modelos nuevos entran inactivos para que un administrador
 * decida cuáles se exponen; con --activar entran listos para usarse, que es
 * lo habitual en la primera sincronización de un entorno nuevo.
 */
class SincronizarModelosCommand extends Command
{
    protected $signature = 'modelos:sincronizar
                            {--activar : Deja activos los modelos nuevos (útil al preparar un entorno)}';

    protected $description = 'Sincroniza ctl_modelo_ia con los modelos del proxy de IA';

    public function handle(ModeloIaService $modelos): int
    {
        $activar = (bool) $this->option('activar');

        $this->info('Consultando los modelos del proxy...');

        $resumen = $modelos->sincronizarDesdeProxy($activar);

        $this->table(
            ['En el proxy', 'Nuevos', 'Desactivados'],
            [[$resumen['total'], $resumen['nuevos'], $resumen['desactivados']]],
        );

        if ($resumen['total'] === 0) {
            $this->warn('El proxy no devolvió ningún modelo. Revisa AI_PROXY_BASE_URL y AI_PROXY_API_KEY.');

            return self::SUCCESS;
        }

        if ($resumen['nuevos'] > 0 && ! $activar) {
            $this->comment('Los modelos nuevos quedan inactivos. Actívalos con:');
            $this->comment('  php artisan modelos:sincronizar --activar');
        }

        if ($resumen['activos'] === 0) {
            $this->warn('No hay ningún modelo activo: el selector del chat se verá vacío.');
        }

        return self::SUCCESS;
    }
}
