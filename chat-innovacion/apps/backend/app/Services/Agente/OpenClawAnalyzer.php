<?php

namespace App\Services\Agente;

use InvalidArgumentException;
use JsonException;

/**
 * Inventario de solo lectura para una copia saneada de OpenClaw.
 * Nunca incluye prompts, rutas completas ni valores de credenciales en el informe.
 */
class OpenClawAnalyzer
{
    private const DIRECTORIOS_OMITIDOS = [
        '.git', '.cache', '.venv', 'venv', 'node_modules', 'vendor', 'dist', 'build',
        '__pycache__', '.next', '.turbo',
    ];

    private const EXTENSIONES_INVENTARIABLES = [
        'md', 'txt', 'json', 'yaml', 'yml', 'toml', 'js', 'ts', 'py', 'sh', 'php',
    ];

    /**
     * @return array{
     *   schema_version: int,
     *   source: array{config_file: string},
     *   counts: array{agents: int, tools: int, commands: int, automations: int, guidance_files: int, project_files: int},
     *   agents: array<int, array{id: string, name: string, model: ?string, has_prompt: bool, workspace_configured: bool, tools: string[], plugins: string[], command_count: int, automation_count: int, compatibility: string[]}>,
     *   files: array{guidance: string[], projects: string[]},
     *   sensitive_settings: string[],
     *   warnings: string[]
     * }
     */
    public function analizar(string $configPath, ?string $guidancePath = null, ?string $projectsPath = null): array
    {
        if (! is_file($configPath) || ! is_readable($configPath)) {
            throw new InvalidArgumentException('No se puede leer el archivo de configuración indicado');
        }

        $contenido = file_get_contents($configPath);

        if ($contenido === false) {
            throw new InvalidArgumentException('No se pudo leer el archivo de configuración indicado');
        }

        try {
            $config = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('El archivo de configuración no contiene JSON válido', 0, $exception);
        }

        if (! is_array($config) || array_is_list($config)) {
            throw new InvalidArgumentException('La raíz de la configuración debe ser un objeto JSON');
        }

        $agentes = $this->extraerAgentes($config);
        $informeAgentes = array_map(fn (array $agente, int $indice) => $this->resumirAgente($agente, $indice), $agentes, array_keys($agentes));
        $guia = $this->listarArchivos($guidancePath);
        $proyectos = $this->listarArchivos($projectsPath);
        $sensibles = $this->encontrarConfiguracionesSensibles($config);

        $totalHerramientas = array_sum(array_map(static fn (array $agente): int => count($agente['tools']), $informeAgentes));
        $totalComandos = array_sum(array_map(static fn (array $agente): int => $agente['command_count'], $informeAgentes));
        $totalAutomatizaciones = array_sum(array_map(static fn (array $agente): int => $agente['automation_count'], $informeAgentes));
        $advertencias = [];

        if ($informeAgentes === []) {
            $advertencias[] = 'No se identificó una lista de agentes reconocible; requiere revisión manual';
        }

        if ($sensibles !== []) {
            $advertencias[] = 'Se detectaron claves con aspecto de credencial; sus valores se omitieron del informe';
        }

        if ($totalComandos > 0) {
            $advertencias[] = 'Hay comandos configurados; requieren reconstrucción y ejecución aislada en sandbox';
        }

        if ($totalHerramientas > 0) {
            $advertencias[] = 'Las herramientas de origen requieren adaptación y autorización explícita';
        }

        return [
            'schema_version' => 1,
            'source' => ['config_file' => basename($configPath)],
            'counts' => [
                'agents' => count($informeAgentes),
                'tools' => $totalHerramientas,
                'commands' => $totalComandos,
                'automations' => $totalAutomatizaciones,
                'guidance_files' => count($guia),
                'project_files' => count($proyectos),
            ],
            'agents' => $informeAgentes,
            'files' => ['guidance' => $guia, 'projects' => $proyectos],
            'sensitive_settings' => $sensibles,
            'warnings' => $advertencias,
        ];
    }

    /** @param array<string, mixed> $config @return array<int, array<string, mixed>> */
    private function extraerAgentes(array $config): array
    {
        $agentes = $config['agents'] ?? null;

        if (! is_array($agentes)) {
            return [];
        }

        $lista = $agentes['list'] ?? null;

        if (is_array($lista)) {
            return array_values(array_filter($lista, 'is_array'));
        }

        if (array_is_list($agentes)) {
            return array_values(array_filter($agentes, 'is_array'));
        }

        $resultado = [];

        foreach ($agentes as $clave => $valor) {
            if (! is_array($valor) || in_array((string) $clave, ['defaults', 'default'], true)) {
                continue;
            }

            if ($this->pareceAgente($valor)) {
                $valor['id'] ??= (string) $clave;
                $resultado[] = $valor;
            }
        }

        return $resultado;
    }

    /** @param array<string, mixed> $datos */
    private function pareceAgente(array $datos): bool
    {
        foreach (['id', 'name', 'workspace', 'model', 'systemPrompt', 'prompt', 'instructions'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $agente @return array{id: string, name: string, model: ?string, has_prompt: bool, workspace_configured: bool, tools: string[], plugins: string[], command_count: int, automation_count: int, compatibility: string[]} */
    private function resumirAgente(array $agente, int $indice): array
    {
        $instrucciones = $agente['instructions'] ?? null;
        $prompt = $agente['systemPrompt'] ?? $agente['system_prompt'] ?? $agente['prompt'] ?? null;

        if (! is_string($prompt) && is_array($instrucciones)) {
            $prompt = $instrucciones['system_prompt'] ?? $instrucciones['prompt'] ?? null;
        }

        $herramientas = $this->nombres($agente['tools'] ?? []);
        $plugins = $this->nombres($agente['plugins'] ?? $agente['skills'] ?? []);
        $comandos = $this->cantidad($agente['commands'] ?? $agente['command'] ?? []);
        $automatizaciones = $this->contarAutomatizaciones($agente);
        $compatibilidad = [];

        if ($herramientas !== []) {
            $compatibilidad[] = 'tools_require_reconstruction';
        }

        if ($comandos > 0) {
            $compatibilidad[] = 'sandbox_required';
        }

        if ($automatizaciones > 0) {
            $compatibilidad[] = 'automation_requires_reconstruction';
        }

        if ($herramientas === [] && $comandos === 0 && $automatizaciones === 0) {
            $compatibilidad[] = 'migrable_con_revision';
        }

        return [
            'id' => $this->texto($agente['id'] ?? $agente['slug'] ?? null, 'agente-' . ($indice + 1)),
            'name' => $this->texto($agente['name'] ?? $agente['nombre'] ?? null, 'Agente ' . ($indice + 1)),
            'model' => $this->nombreModelo($agente['model'] ?? $agente['modelo'] ?? null),
            'has_prompt' => is_string($prompt) && trim($prompt) !== '',
            'workspace_configured' => is_string($agente['workspace'] ?? null) && trim($agente['workspace']) !== '',
            'tools' => $herramientas,
            'plugins' => $plugins,
            'command_count' => $comandos,
            'automation_count' => $automatizaciones,
            'compatibility' => $compatibilidad,
        ];
    }

    /** @return string[] */
    private function nombres(mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $nombres = [];

        foreach ($valor as $clave => $item) {
            if (is_string($item) && trim($item) !== '') {
                $nombres[] = trim($item);
            } elseif (is_array($item)) {
                $nombre = $item['name'] ?? $item['id'] ?? $item['slug'] ?? (is_string($clave) ? $clave : null);

                if (is_string($nombre) && trim($nombre) !== '') {
                    $nombres[] = trim($nombre);
                }
            }
        }

        return array_values(array_unique($nombres));
    }

    private function cantidad(mixed $valor): int
    {
        if (is_array($valor)) {
            return count($valor);
        }

        return is_string($valor) && trim($valor) !== '' ? 1 : 0;
    }

    /** @param array<string, mixed> $agente */
    private function contarAutomatizaciones(array $agente): int
    {
        $total = 0;

        foreach (['automation', 'automations', 'cron', 'schedules', 'jobs', 'workflows'] as $clave) {
            if (array_key_exists($clave, $agente)) {
                $total += max(1, $this->cantidad($agente[$clave]));
            }
        }

        return $total;
    }

    private function nombreModelo(mixed $modelo): ?string
    {
        if (is_string($modelo) && trim($modelo) !== '') {
            return trim($modelo);
        }

        if (is_array($modelo)) {
            $nombre = $modelo['id'] ?? $modelo['name'] ?? $modelo['model'] ?? null;

            return is_string($nombre) && trim($nombre) !== '' ? trim($nombre) : null;
        }

        return null;
    }

    /** @param array<mixed> $datos @return string[] */
    private function encontrarConfiguracionesSensibles(array $datos, string $ruta = '$'): array
    {
        $rutas = [];

        foreach ($datos as $clave => $valor) {
            $nombre = (string) $clave;
            $rutaHija = is_int($clave) ? $ruta . '[' . $clave . ']' : $ruta . '.' . $nombre;

            if (preg_match('/api[_-]?key|secret|token|password|passwd|credential|private[_-]?key/i', $nombre) === 1) {
                $rutas[] = $rutaHija;
            }

            if (is_array($valor)) {
                $rutas = [...$rutas, ...$this->encontrarConfiguracionesSensibles($valor, $rutaHija)];
            }
        }

        return array_values(array_unique($rutas));
    }

    /** @return string[] */
    private function listarArchivos(?string $directorio): array
    {
        if ($directorio === null || trim($directorio) === '') {
            return [];
        }

        $raiz = realpath($directorio);

        if ($raiz === false || ! is_dir($raiz) || is_link($directorio)) {
            throw new InvalidArgumentException('La ruta de inventario debe ser un directorio accesible');
        }

        $archivos = [];
        $this->recorrerDirectorio($raiz, $raiz, $archivos);
        sort($archivos);

        return $archivos;
    }

    /** @param string[] $archivos */
    private function recorrerDirectorio(string $raiz, string $directorio, array &$archivos): void
    {
        $entradas = scandir($directorio);

        if ($entradas === false) {
            throw new InvalidArgumentException('No se pudo leer uno de los directorios de inventario');
        }

        foreach ($entradas as $entrada) {
            if ($entrada === '.' || $entrada === '..' || str_starts_with($entrada, '.')) {
                continue;
            }

            $ruta = $directorio . DIRECTORY_SEPARATOR . $entrada;

            if (is_link($ruta)) {
                continue;
            }

            if (is_dir($ruta)) {
                if (! in_array($entrada, self::DIRECTORIOS_OMITIDOS, true)) {
                    $this->recorrerDirectorio($raiz, $ruta, $archivos);
                }

                continue;
            }

            if (! is_file($ruta) || $this->pareceSecreto($entrada)) {
                continue;
            }

            $extension = strtolower(pathinfo($entrada, PATHINFO_EXTENSION));

            if (! in_array($extension, self::EXTENSIONES_INVENTARIABLES, true)) {
                continue;
            }

            $relativo = substr($ruta, strlen($raiz) + 1);
            $archivos[] = str_replace(DIRECTORY_SEPARATOR, '/', $relativo);
        }
    }

    private function pareceSecreto(string $nombre): bool
    {
        return preg_match('/(^\.env|secret|token|credential|private.?key|\.pem$|\.key$)/i', $nombre) === 1;
    }

    private function texto(mixed $valor, string $alternativa): string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : $alternativa;
    }
}
