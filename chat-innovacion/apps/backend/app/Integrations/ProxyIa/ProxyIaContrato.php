<?php

namespace App\Integrations\ProxyIa;

use App\Integrations\ProxyIa\Dto\FragmentoDto;
use App\Integrations\ProxyIa\Dto\ModeloDto;
use App\Integrations\ProxyIa\Dto\RespuestaAgenteDto;
use Generator;

/**
 * Contrato del proveedor de modelos de IA.
 *
 * Los Services dependen de esta interfaz, no de la implementación: cambiar de
 * proveedor no toca la lógica de negocio (RNF-04). El transporte vive en
 * app/Integrations/ (AGENTS.md, "Integraciones externas").
 */
interface ProxyIaContrato
{
    /**
     * Modelos que el proveedor expone. Si se recibe una Virtual Key, consulta
     * con ella (permite validar una clave personal contra LiteLLM).
     *
     * @return array<int, ModeloDto>
     */
    public function listarModelos(?string $claveVirtual = null): array;

    /**
     * Genera una respuesta en streaming. Si se proporciona una Virtual Key,
     * se usa en esta solicitud; de lo contrario se utiliza la credencial global.
     *
     * @param  array<int, array{role: string, content: string}>  $mensajes
     * @return Generator<int, FragmentoDto>
     */
    public function generarStream(
        string $claveModelo,
        array $mensajes,
        float $temperatura,
        ?int $maxTokens = null,
        ?string $claveVirtual = null,
    ): Generator;

    /**
     * Completa una iteración del motor de agentes con soporte OpenAI `tools` y `tool_calls`.
     *
     * @param  array<int, array<string, mixed>>  $mensajes
     * @param  array<int, array<string, mixed>>  $herramientas
     */
    public function completarConHerramientas(
        string $claveModelo,
        array $mensajes,
        array $herramientas,
        float $temperatura,
        ?int $maxTokens = null,
        ?string $claveVirtual = null,
    ): RespuestaAgenteDto;

    /**
     * Identificador de la última petición, para auditarla ante el proveedor.
     */
    public function ultimoIdPeticion(): ?string;
}
