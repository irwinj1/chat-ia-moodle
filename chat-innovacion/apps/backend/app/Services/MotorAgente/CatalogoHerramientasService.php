<?php

namespace App\Services\MotorAgente;

use Illuminate\Support\Str;

class CatalogoHerramientasService
{
    public const TIPO_LECTURA   = 'lectura';
    public const TIPO_ESCRITURA = 'escritura';
    public const TIPO_SANDBOX   = 'sandbox';
    public const TIPO_PROHIBIDA = 'prohibida';

    /** @var list<string> */
    private const PROHIBIDAS_EXPLICITAS = [
        'shell_exec', 'bash', 'host_command', 'exec_command', 'raw_http', 'filesystem_host',
    ];

    /**
     * @return array<string, array{nombre: string, tipo: string, requiere_aprobacion: bool, descripcion: string, parametros: array<string, mixed>}>
     */
    public function catalogo(): array
    {
        return [
            'moodle_get_categories' => $this->def('moodle_get_categories', self::TIPO_LECTURA, false, 'Lista categorías visibles en Moodle.', ['instance_key' => ['type' => 'string']], ['instance_key']),
            'moodle_get_courses' => $this->def('moodle_get_courses', self::TIPO_LECTURA, false, 'Lista cursos inscritos en Moodle.', ['instance_key' => ['type' => 'string']], ['instance_key']),
            'moodle_get_course_contents' => $this->def('moodle_get_course_contents', self::TIPO_LECTURA, false, 'Obtiene secciones de un curso Moodle.', ['instance_key' => ['type' => 'string'], 'course_id' => ['type' => 'integer']], ['instance_key', 'course_id']),
            'moodle_get_assignments' => $this->def('moodle_get_assignments', self::TIPO_LECTURA, false, 'Lista tareas de un curso Moodle.', ['instance_key' => ['type' => 'string'], 'course_id' => ['type' => 'integer']], ['instance_key', 'course_id']),
            'moodle_get_submissions' => $this->def('moodle_get_submissions', self::TIPO_LECTURA, false, 'Lee entregas de una tarea Moodle.', ['instance_key' => ['type' => 'string'], 'course_id' => ['type' => 'integer'], 'assignment_id' => ['type' => 'integer']], ['instance_key', 'course_id', 'assignment_id']),
            'workspace_list_files' => $this->def('workspace_list_files', self::TIPO_LECTURA, false, 'Lista archivos privados del workspace.', [], []),
            'workspace_read_file' => $this->def('workspace_read_file', self::TIPO_LECTURA, false, 'Lee texto de un archivo del workspace.', ['archivo_id' => ['type' => 'integer']], ['archivo_id']),
            'memoria_buscar' => $this->def('memoria_buscar', self::TIPO_LECTURA, false, 'Busca recuerdos privados del agente.', ['consulta' => ['type' => 'string']], []),
            'memoria_guardar' => $this->def('memoria_guardar', self::TIPO_LECTURA, false, 'Guarda un recuerdo privado del agente.', ['clave' => ['type' => 'string'], 'contenido' => ['type' => 'string'], 'categoria' => ['type' => 'string']], ['clave', 'contenido']),
            'web_search' => $this->def('web_search', self::TIPO_LECTURA, false, 'Busca información actualizada en internet y devuelve títulos, URLs y resúmenes.', ['query' => ['type' => 'string'], 'max_results' => ['type' => 'integer']], ['query']),
            'moodle_create_course' => $this->def('moodle_create_course', self::TIPO_ESCRITURA, true, 'Crea un curso en Moodle tras aprobación humana.', ['instance_key' => ['type' => 'string'], 'fullname' => ['type' => 'string'], 'shortname' => ['type' => 'string'], 'category_id' => ['type' => 'integer']], ['instance_key', 'fullname', 'shortname', 'category_id']),
            'moodle_proponer_evaluacion' => $this->def('moodle_proponer_evaluacion', self::TIPO_ESCRITURA, true, 'Genera borrador de evaluación pendiente sin publicar.', ['instance_key' => ['type' => 'string'], 'course_id' => ['type' => 'integer'], 'assignment_id' => ['type' => 'integer'], 'submission_id' => ['type' => 'integer'], 'model_id' => ['type' => 'integer'], 'criteria' => ['type' => 'array']], ['instance_key', 'course_id', 'assignment_id', 'submission_id', 'model_id', 'criteria']),
            'sandbox_ejecutar_python' => $this->def('sandbox_ejecutar_python', self::TIPO_SANDBOX, false, 'Ejecuta Python en sandbox aislado sin red.', ['codigo' => ['type' => 'string'], 'timeout' => ['type' => 'integer']], ['codigo']),
        ];
    }

    public function esProhibida(string $nombre): bool
    {
        return in_array(strtolower(trim($nombre)), self::PROHIBIDAS_EXPLICITAS, true) || ! array_key_exists($nombre, $this->catalogo());
    }

    /** @return array{nombre: string, tipo: string, requiere_aprobacion: bool, descripcion: string, parametros: array<string, mixed>}|null */
    public function definicion(string $nombre): ?array
    {
        return $this->catalogo()[$nombre] ?? null;
    }

    /** @param array<int, string> $permitidas @return array<int, array<string, mixed>> */
    public function esquemasOpenAi(array $permitidas): array
    {
        $catalogo = $this->catalogo();
        $esquemas = [];

        foreach ($permitidas as $nombre) {
            if (isset($catalogo[$nombre])) {
                $def = $catalogo[$nombre];
                $esquemas[] = [
                    'type'     => 'function',
                    'function' => ['name' => $def['nombre'], 'description' => $def['descripcion'], 'parameters' => $def['parametros']],
                ];
            }
        }

        return $esquemas;
    }

    /** @param array<string, mixed> $argumentos */
    public function resumenAprobacion(string $nombre, array $argumentos): string
    {
        return match ($nombre) {
            'moodle_create_course' => sprintf('Crear curso "%s" (%s) en Moodle [%s]', (string) ($argumentos['fullname'] ?? ''), (string) ($argumentos['shortname'] ?? ''), (string) ($argumentos['instance_key'] ?? '')),
            'moodle_proponer_evaluacion' => sprintf('Generar borrador de evaluación para entrega #%d en Moodle [%s]', (int) ($argumentos['submission_id'] ?? 0), (string) ($argumentos['instance_key'] ?? '')),
            default => Str::limit("Ejecutar herramienta {$nombre}", 250),
        };
    }

    /** @param array<string, mixed> $props @param list<string> $required @return array{nombre: string, tipo: string, requiere_aprobacion: bool, descripcion: string, parametros: array<string, mixed>} */
    private function def(string $nombre, string $tipo, bool $aprobacion, string $desc, array $props, array $required): array
    {
        return ['nombre' => $nombre, 'tipo' => $tipo, 'requiere_aprobacion' => $aprobacion, 'descripcion' => $desc, 'parametros' => ['type' => 'object', 'properties' => $props, 'required' => $required]];
    }
}
