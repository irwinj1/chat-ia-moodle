<?php

namespace App\Services\Agente;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\CtlGrupo;
use App\Models\CtlModeloIa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;

/**
 * Importa definiciones de agentes desde `.json` (OpenClaw o agente individual) o `.md`.
 */
class AgenteImportService
{
    public function __construct(
        private readonly AgenteVersionService $versiones,
    ) {}

    /**
     * @param  array{aplicar?: bool, activar?: bool, grupo_ids?: array<int, int>}  $opciones
     * @return array{status: string, counts: array{to_create: int, new_version: int}, agents: array<int, array<string, mixed>>}
     */
    public function importarContenido(
        string $formato,
        string $contenido,
        ?string $nombreArchivo = null,
        array $opciones = [],
        ?int $actorId = null,
    ): array {
        $aplicar = (bool) ($opciones['aplicar'] ?? true);
        $activar = (bool) ($opciones['activar'] ?? false);
        $grupoIds = array_values(array_unique(array_map('intval', $opciones['grupo_ids'] ?? [])));

        if ($grupoIds !== [] && CtlGrupo::whereIn('id', $grupoIds)->count() !== count($grupoIds)) {
            throw new ApiException('Uno o más grupos no existen', 422, 'GRUPO_NO_ENCONTRADO');
        }

        $definiciones = strtolower($formato) === 'md'
            ? [$this->parsearMarkdown($contenido, $nombreArchivo)]
            : $this->parsearJson($contenido);

        $conteos = ['to_create' => 0, 'new_version' => 0];
        $informe = [];

        foreach ($definiciones as $def) {
            $existente = $def['external_id'] !== null
                ? CtlAgente::where('external_id', $def['external_id'])->first()
                : CtlAgente::where('nombre', $def['nombre'])->first();

            $accion = $existente === null ? 'to_create' : 'new_version';
            $conteos[$accion]++;

            $entrada = [
                'external_id'    => $def['external_id'],
                'nombre'         => $def['nombre'],
                'descripcion'    => $def['descripcion'],
                'action'         => $accion,
                'herramientas'   => $def['herramientas'],
                'archivos_count' => count($def['archivos']),
            ];

            if ($aplicar) {
                $entrada = $this->aplicarDefinicion($def, $existente, $activar, $grupoIds, $actorId, $entrada);
            }

            $informe[] = $entrada;
        }

        return [
            'status' => $aplicar ? 'applied' : 'dry_run',
            'counts' => $conteos,
            'agents' => $informe,
        ];
    }

    /**
     * @param  array<string, mixed>  $def
     * @param  array<int, int>  $grupoIds
     * @param  array<string, mixed>  $entrada
     * @return array<string, mixed>
     */
    private function aplicarDefinicion(
        array $def,
        ?CtlAgente $existente,
        bool $activar,
        array $grupoIds,
        ?int $actorId,
        array $entrada,
    ): array {
        DB::transaction(function () use ($def, $existente, $activar, $grupoIds, $actorId, &$entrada): void {
            if ($existente === null) {
                $agente = CtlAgente::create([
                    'external_id'    => $def['external_id'],
                    'nombre'         => $def['nombre'],
                    'descripcion'    => $def['descripcion'],
                    'prompt_sistema' => $def['prompt_sistema'],
                    'modelo_id'      => $def['modelo_id'],
                    'temperatura'    => $def['temperatura'],
                    'max_tokens'     => $def['max_tokens'],
                    'herramientas'   => $def['herramientas'],
                    'activo'         => $activar,
                ]);
            } else {
                $agente = $existente;
                if ($activar && ! $agente->activo) {
                    $agente->update(['activo' => true]);
                }
            }

            $payload = [
                'nombre'         => $def['nombre'],
                'descripcion'    => $def['descripcion'],
                'prompt_sistema' => $def['prompt_sistema'],
                'modelo_id'      => $def['modelo_id'],
                'modelo_origen'  => $def['modelo_origen'],
                'temperatura'    => $def['temperatura'],
                'max_tokens'     => $def['max_tokens'],
                'herramientas'   => $def['herramientas'],
                'archivos'       => $def['archivos'],
            ];

            if ($grupoIds !== []) {
                $payload['grupo_ids'] = $grupoIds;
            }

            $version = $this->versiones->publicarSiguiente((int) $agente->id, $payload, $actorId);
            $entrada['agente_id'] = $agente->id;
            $entrada['version'] = $version->version;
            $entrada['activo'] = $agente->fresh()->activo;
        });

        return $entrada;
    }

    /** @return array<int, array<string, mixed>> */
    private function parsearJson(string $contenido): array
    {
        try {
            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ApiException('El contenido JSON no es válido', 422, 'JSON_INVALIDO');
        }

        if (! is_array($datos)) {
            throw new ApiException('El JSON debe representar un objeto o lista de agentes', 422, 'JSON_INVALIDO');
        }

        $lista = isset($datos['agents']['list']) && is_array($datos['agents']['list'])
            ? $datos['agents']['list']
            : (array_is_list($datos) ? $datos : [$datos]);

        $lista = array_values(array_filter($lista, 'is_array'));

        if ($lista === []) {
            throw new ApiException('No se encontraron agentes válidos en el JSON', 422, 'JSON_SIN_AGENTES');
        }

        return array_map(fn (array $item, int $idx) => $this->mapearJson($item, $idx), $lista, array_keys($lista));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function mapearJson(array $item, int $indice): array
    {
        $nombre = trim((string) ($item['name'] ?? $item['nombre'] ?? ('Agente importado ' . ($indice + 1))));
        $externalId = trim((string) ($item['external_id'] ?? $item['id'] ?? $item['slug'] ?? Str::slug($nombre)));
        $inst = is_array($item['instructions'] ?? null) ? $item['instructions'] : [];
        $prompt = (string) ($item['systemPrompt'] ?? $item['system_prompt'] ?? $item['prompt_sistema'] ?? $item['prompt'] ?? $inst['system_prompt'] ?? '');
        $desc = trim((string) ($item['description'] ?? $item['descripcion'] ?? 'Agente importado desde archivo JSON'));
        $modeloOrigen = trim((string) ($item['model'] ?? $item['modelo'] ?? ''));
        $modelo = $modeloOrigen !== '' ? CtlModeloIa::where('clave_modelo', $modeloOrigen)->first() : null;
        $temp = $item['temperature'] ?? $item['temperatura'] ?? 0.70;
        $max = filter_var($item['maxTokens'] ?? $item['max_tokens'] ?? null, FILTER_VALIDATE_INT);

        $herramientas = [];
        foreach (is_array($item['tools'] ?? $item['herramientas'] ?? null) ? ($item['tools'] ?? $item['herramientas']) : [] as $h) {
            $n = is_string($h) ? trim($h) : (is_array($h) && is_string($h['name'] ?? $h['id'] ?? null) ? trim((string) ($h['name'] ?? $h['id'])) : '');
            if ($n !== '') {
                $herramientas[] = $n;
            }
        }

        return [
            'external_id'    => $externalId !== '' ? $externalId : null,
            'nombre'         => Str::limit($nombre, 150, ''),
            'descripcion'    => Str::limit($desc, 255, ''),
            'prompt_sistema' => $prompt,
            'modelo_id'      => $modelo?->id,
            'modelo_origen'  => $modeloOrigen !== '' ? $modeloOrigen : null,
            'temperatura'    => is_numeric($temp) && (float) $temp >= 0 && (float) $temp <= 2 ? (float) $temp : 0.70,
            'max_tokens'     => $max !== false && $max > 0 ? $max : null,
            'herramientas'   => array_values(array_unique($herramientas)),
            'archivos'       => is_array($item['archivos'] ?? $item['files'] ?? null) ? ($item['archivos'] ?? $item['files']) : [],
        ];
    }

    /** @return array<string, mixed> */
    private function parsearMarkdown(string $contenido, ?string $nombreArchivo): array
    {
        $limpio = trim($contenido);

        if ($limpio === '') {
            throw new ApiException('El archivo Markdown está vacío', 422, 'MARKDOWN_VACIO');
        }

        $titulo = preg_match('/^#\s+(.+)$/m', $limpio, $m) === 1 ? trim($m[1]) : null;
        $base = $nombreArchivo !== null && trim($nombreArchivo) !== '' ? pathinfo(trim($nombreArchivo), PATHINFO_FILENAME) : 'agente-markdown';
        $nombre = Str::limit($titulo ?? Str::headline($base), 150, '');
        $archivo = $nombreArchivo !== null && trim($nombreArchivo) !== '' ? basename(trim($nombreArchivo)) : Str::slug($nombre) . '.md';

        return [
            'external_id'    => Str::slug($nombre) ?: null,
            'nombre'         => $nombre,
            'descripcion'    => Str::limit("Agente configurado desde {$archivo}", 255, ''),
            'prompt_sistema' => $limpio,
            'modelo_id'      => null,
            'modelo_origen'  => null,
            'temperatura'    => 0.50,
            'max_tokens'     => null,
            'herramientas'   => [],
            'archivos'       => [['nombre' => $archivo, 'tipo' => 'md', 'contenido' => $limpio]],
        ];
    }
}
