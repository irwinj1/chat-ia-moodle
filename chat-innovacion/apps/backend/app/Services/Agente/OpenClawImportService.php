<?php

namespace App\Services\Agente;

use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\CtlModeloIa;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

/** Importador idempotente de metadatos; nunca ejecuta herramientas ni comandos de origen. */
class OpenClawImportService
{
    public function __construct(private readonly AgenteVersionService $versiones) {}

    /**
     * @return array{status: string, counts: array{to_create: int, new_version: int, unchanged: int, blocked: int}, agents: array<int, array<string, mixed>>}
     */
    public function importar(string $configPath, bool $aplicar = false): array
    {
        $origenes = $this->leerAgentes($configPath);
        $planes = array_map(fn (array $origen, int $indice) => $this->planificar($origen, $indice), $origenes, array_keys($origenes));
        $conteos = ['to_create' => 0, 'new_version' => 0, 'unchanged' => 0, 'blocked' => 0];

        foreach ($planes as &$plan) {
            $accion = $plan['action'];
            $conteos[$accion]++;

            if (! $aplicar || ! in_array($accion, ['to_create', 'new_version'], true)) {
                continue;
            }

            DB::transaction(function () use (&$plan, $accion): void {
                $datos = $plan['snapshot'];
                $agente = $accion === 'to_create'
                    ? CtlAgente::query()->create([
                        'external_id' => $plan['external_id'],
                        'nombre' => $datos['nombre'],
                        'descripcion' => $datos['descripcion'],
                        'prompt_sistema' => $datos['prompt_sistema'],
                        'modelo_id' => $datos['modelo_id'],
                        'temperatura' => $datos['temperatura'],
                        'max_tokens' => $datos['max_tokens'],
                        'herramientas' => $datos['herramientas'],
                        'activo' => false,
                    ])
                    : CtlAgente::query()->where('external_id', $plan['external_id'])->firstOrFail();

                if ($accion === 'new_version') {
                    $agente->update([
                        'nombre' => $datos['nombre'],
                        'descripcion' => $datos['descripcion'],
                        'prompt_sistema' => $datos['prompt_sistema'],
                        'modelo_id' => $datos['modelo_id'],
                        'temperatura' => $datos['temperatura'],
                        'max_tokens' => $datos['max_tokens'],
                        'herramientas' => $datos['herramientas'],
                    ]);
                }

                $version = $this->versiones->publicarSiguiente((int) $agente->id, [
                    'nombre' => $datos['nombre'],
                    'descripcion' => $datos['descripcion'],
                    'prompt_sistema' => $datos['prompt_sistema'],
                    'modelo_id' => $datos['modelo_id'],
                    'modelo_origen' => $datos['modelo_origen'],
                    'temperatura' => $datos['temperatura'],
                    'max_tokens' => $datos['max_tokens'],
                    'herramientas' => $datos['herramientas'],
                    'archivos' => [],
                ]);

                $plan['imported_agent_id'] = $agente->id;
                $plan['version'] = $version->version;
            });
        }
        unset($plan);

        $agentesInforme = array_map(static function (array $plan): array {
            unset($plan['snapshot']);

            return $plan;
        }, $planes);

        return [
            'status' => $aplicar ? 'applied' : 'dry_run',
            'counts' => $conteos,
            'agents' => $agentesInforme,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function leerAgentes(string $configPath): array
    {
        if (! is_file($configPath) || ! is_readable($configPath)) {
            throw new InvalidArgumentException('No se puede leer el archivo OpenClaw indicado');
        }

        $contenido = file_get_contents($configPath);

        if ($contenido === false) {
            throw new InvalidArgumentException('No se pudo leer el archivo OpenClaw indicado');
        }

        try {
            $config = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('La configuración OpenClaw no contiene JSON válido', 0, $exception);
        }

        if (! is_array($config) || array_is_list($config)) {
            throw new InvalidArgumentException('La raíz de la configuración OpenClaw debe ser un objeto JSON');
        }

        $agentes = $config['agents']['list'] ?? null;

        if (! is_array($agentes)) {
            throw new InvalidArgumentException('No se encontró agents.list; revisa el formato de OpenClaw antes de importar');
        }

        return array_values(array_filter($agentes, 'is_array'));
    }

    /** @param array<string, mixed> $origen @return array<string, mixed> */
    private function planificar(array $origen, int $indice): array
    {
        $idExterno = $origen['id'] ?? $origen['slug'] ?? null;
        $nombre = $this->texto($origen['name'] ?? $origen['nombre'] ?? null);
        $instrucciones = is_array($origen['instructions'] ?? null) ? $origen['instructions'] : [];
        $prompt = $origen['systemPrompt'] ?? $origen['system_prompt'] ?? $origen['prompt'] ?? $instrucciones['system_prompt'] ?? '';
        $modeloOrigen = $this->texto($origen['model'] ?? $origen['modelo'] ?? null);
        $modelo = $modeloOrigen !== null
            ? CtlModeloIa::query()->where('clave_modelo', $modeloOrigen)->first()
            : null;
        $herramientas = $this->listaNombres($origen['tools'] ?? []);
        $descripcion = $this->texto($origen['description'] ?? $origen['descripcion'] ?? null) ?? 'Agente importado desde OpenClaw';
        $temperatura = is_numeric($origen['temperature'] ?? null) && (float) $origen['temperature'] >= 0 && (float) $origen['temperature'] <= 2
            ? (float) $origen['temperature']
            : 0.70;
        $maxTokens = filter_var($origen['maxTokens'] ?? $origen['max_tokens'] ?? null, FILTER_VALIDATE_INT);
        $maxTokens = $maxTokens !== false && $maxTokens > 0 ? $maxTokens : null;
        $advertencias = [];

        if (! is_string($idExterno) || trim($idExterno) === '') {
            $advertencias[] = 'missing_stable_external_id';
        }

        if ($modeloOrigen !== null && $modelo === null) {
            $advertencias[] = 'model_not_in_institutional_catalog';
        }

        if ($herramientas !== []) {
            $advertencias[] = 'tools_require_reconstruction';
        }

        if ($this->cantidad($origen['commands'] ?? []) > 0) {
            $advertencias[] = 'commands_require_sandbox';
        }

        if ($this->cantidad($origen['automation'] ?? $origen['automations'] ?? []) > 0) {
            $advertencias[] = 'automations_require_reconstruction';
        }

        if (is_string($idExterno) && trim($idExterno) !== '') {
            $existente = CtlAgente::query()->where('external_id', trim($idExterno))->first();
            $snapshot = [
                'nombre' => $nombre ?? 'Agente importado ' . ($indice + 1),
                'descripcion' => $descripcion,
                'prompt_sistema' => is_string($prompt) ? $prompt : '',
                'modelo_id' => $modelo?->id,
                'modelo_origen' => $modeloOrigen,
                'temperatura' => $temperatura,
                'max_tokens' => $maxTokens,
                'herramientas' => $herramientas,
            ];
            $activa = $existente?->versionActiva;
            $accion = $existente === null ? 'to_create' : ($this->coincide($activa, $snapshot) ? 'unchanged' : 'new_version');
        } else {
            $existente = null;
            $snapshot = [];
            $accion = 'blocked';
        }

        return [
            'external_id' => is_string($idExterno) ? trim($idExterno) : null,
            'name' => $nombre ?? 'Agente importado ' . ($indice + 1),
            'action' => $accion,
            'active_after_import' => $existente->activo ?? false,
            'warnings' => array_values(array_unique($advertencias)),
            'snapshot' => $snapshot,
        ];
    }

    /** @param array<string, mixed> $snapshot */
    private function coincide(?CtlAgenteVersion $version, array $snapshot): bool
    {
        if ($version === null) {
            return false;
        }

        foreach (['nombre', 'descripcion', 'prompt_sistema', 'modelo_id', 'modelo_origen', 'max_tokens', 'herramientas'] as $campo) {
            if ($version->getAttribute($campo) !== $snapshot[$campo]) {
                return false;
            }
        }

        return (float) $version->temperatura === (float) $snapshot['temperatura'];
    }

    /** @return string[] */
    private function listaNombres(mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $resultado = [];

        foreach ($valor as $item) {
            if (is_string($item) && trim($item) !== '') {
                $resultado[] = trim($item);
            } elseif (is_array($item)) {
                $nombre = $item['name'] ?? $item['id'] ?? $item['slug'] ?? null;

                if (is_string($nombre) && trim($nombre) !== '') {
                    $resultado[] = trim($nombre);
                }
            }
        }

        return array_values(array_unique($resultado));
    }

    private function cantidad(mixed $valor): int
    {
        return is_array($valor) ? count($valor) : (is_string($valor) && trim($valor) !== '' ? 1 : 0);
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
