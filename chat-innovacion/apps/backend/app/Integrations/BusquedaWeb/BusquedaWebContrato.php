<?php

namespace App\Integrations\BusquedaWeb;

use App\Integrations\BusquedaWeb\Dto\ResultadoBusquedaWebDto;

/**
 * Contrato para consultar información actualizada en internet.
 *
 * Las implementaciones de transporte HTTP viven en app/Integrations/BusquedaWeb/;
 * los Services solo dependen de esta interfaz.
 */
interface BusquedaWebContrato
{
    public function estaHabilitada(): bool;

    /**
     * Ejecuta una consulta en el motor web configurado y devuelve resultados saneados.
     *
     * @return array<int, ResultadoBusquedaWebDto>
     */
    public function buscar(string $consulta, int $limite = 5): array;
}
