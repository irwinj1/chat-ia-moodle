<?php

namespace App\Services\MotorAgente;

use App\Exceptions\ApiException;
use App\Integrations\BusquedaWeb\BusquedaWebContrato;
use App\Integrations\BusquedaWeb\Dto\ResultadoBusquedaWebDto;
use App\Integrations\Sandbox\SandboxContrato;
use App\Services\Moodle\MoodleConnectionService;
use App\Services\Moodle\MoodleCourseOperationService;
use App\Services\Moodle\MoodleGradeEvaluationService;
use App\Services\Workspace\ArchivoWorkspaceService;
use App\Services\Workspace\MemoriaAgenteService;

class RegistroHerramientasService
{
    public function __construct(
        private readonly CatalogoHerramientasService $catalogo,
        private readonly MoodleConnectionService $moodleConexiones,
        private readonly MoodleCourseOperationService $moodleOperaciones,
        private readonly MoodleGradeEvaluationService $moodleEvaluaciones,
        private readonly ArchivoWorkspaceService $archivos,
        private readonly MemoriaAgenteService $memorias,
        private readonly SandboxContrato $sandbox,
        private readonly BusquedaWebContrato $busquedaWeb,
    ) {}

    public function catalogoService(): CatalogoHerramientasService
    {
        return $this->catalogo;
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    public function ejecutar(int $usuarioId, int $agenteId, string $nombre, array $argumentos): array
    {
        return match ($nombre) {
            'moodle_get_categories' => ['categorias' => $this->moodleConexiones->listarCategorias($usuarioId, (string) ($argumentos['instance_key'] ?? ''))],
            'moodle_get_courses' => ['cursos' => $this->moodleConexiones->listarCursosInscritos($usuarioId, (string) ($argumentos['instance_key'] ?? ''))],
            'moodle_get_course_contents' => ['contenidos' => $this->moodleConexiones->listarContenidosCurso($usuarioId, (string) ($argumentos['instance_key'] ?? ''), (int) ($argumentos['course_id'] ?? 0))],
            'moodle_get_assignments' => ['asignaciones' => $this->moodleConexiones->listarAsignaciones($usuarioId, (string) ($argumentos['instance_key'] ?? ''), (int) ($argumentos['course_id'] ?? 0))],
            'moodle_get_submissions' => ['entregas' => $this->moodleConexiones->listarEntregas($usuarioId, (string) ($argumentos['instance_key'] ?? ''), (int) ($argumentos['course_id'] ?? 0), (int) ($argumentos['assignment_id'] ?? 0))],
            'workspace_list_files' => ['archivos' => $this->archivos->listar($usuarioId)->map(static fn ($a): array => ['id' => $a->id, 'nombre_original' => $a->nombre_original, 'tamano_bytes' => $a->tamano_bytes])->all()],
            'workspace_read_file' => ['archivo_id' => (int) ($argumentos['archivo_id'] ?? 0), 'texto' => $this->archivos->leerContenidoTexto($usuarioId, (int) ($argumentos['archivo_id'] ?? 0))],
            'memoria_buscar' => ['memorias' => $this->memorias->listar($usuarioId, $agenteId, is_string($argumentos['consulta'] ?? null) ? $argumentos['consulta'] : null)->map(static fn ($m): array => ['clave' => $m->clave, 'contenido' => $m->contenido, 'categoria' => $m->categoria])->all()],
            'memoria_guardar' => $this->guardarMemoria($usuarioId, $agenteId, $argumentos),
            'web_search' => $this->buscarEnWeb($argumentos),
            'moodle_create_course' => $this->crearCursoMoodle($usuarioId, $argumentos),
            'moodle_proponer_evaluacion' => $this->proponerEvaluacion($usuarioId, $argumentos),
            'sandbox_ejecutar_python' => $this->ejecutarSandbox($argumentos),
            default => throw new ApiException('La herramienta solicitada no está permitida', 403, 'HERRAMIENTA_PROHIBIDA'),
        };
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function guardarMemoria(int $usuarioId, int $agenteId, array $argumentos): array
    {
        $clave = trim((string) ($argumentos['clave'] ?? ''));
        $contenido = trim((string) ($argumentos['contenido'] ?? ''));

        if ($clave === '' || $contenido === '') {
            throw new ApiException('La clave y el contenido son obligatorios', 422, 'MEMORIA_DATOS_INVALIDOS');
        }

        $m = $this->memorias->guardar($usuarioId, $clave, $contenido, $agenteId, (string) ($argumentos['categoria'] ?? 'general'));

        return ['id' => $m->id, 'clave' => $m->clave];
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function crearCursoMoodle(int $usuarioId, array $argumentos): array
    {
        $op = $this->moodleOperaciones->prepararCreacion($usuarioId, [
            'instance_key' => (string) ($argumentos['instance_key'] ?? ''), 'fullname' => (string) ($argumentos['fullname'] ?? ''),
            'shortname' => (string) ($argumentos['shortname'] ?? ''), 'category_id' => (int) ($argumentos['category_id'] ?? 0),
            'summary' => isset($argumentos['summary']) ? (string) $argumentos['summary'] : null,
        ]);
        $done = $this->moodleOperaciones->aprobarCreacion($usuarioId, (int) $op->id);

        return ['operacion_id' => $done->id, 'status' => $done->status, 'result' => $done->result];
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function proponerEvaluacion(int $usuarioId, array $argumentos): array
    {
        /** @var array<int, array{id: string, description: string, max_points: int|float|string}> $criteria */
        $criteria = is_array($argumentos['criteria'] ?? null) ? $argumentos['criteria'] : [];
        $ev = $this->moodleEvaluaciones->generarPropuesta($usuarioId, [
            'instance_key' => (string) ($argumentos['instance_key'] ?? ''), 'course_id' => (int) ($argumentos['course_id'] ?? 0),
            'assignment_id' => (int) ($argumentos['assignment_id'] ?? 0), 'submission_id' => (int) ($argumentos['submission_id'] ?? 0),
            'model_id' => (int) ($argumentos['model_id'] ?? 0), 'criteria' => $criteria,
        ]);

        return ['evaluacion_id' => $ev->id, 'status' => $ev->status, 'grade_proposed' => $ev->grade_proposed, 'nota_publicada' => false];
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function buscarEnWeb(array $argumentos): array
    {
        $consulta = trim((string) ($argumentos['query'] ?? ''));

        if ($consulta === '') {
            throw new ApiException('La consulta de búsqueda no puede estar vacía', 422, 'BUSQUEDA_WEB_CONSULTA_VACIA');
        }

        $limite = (int) ($argumentos['max_results'] ?? config('services.busqueda_web.max_results', 5));
        $resultados = $this->busquedaWeb->buscar($consulta, $limite);

        return [
            'fecha_actual' => now()->format('Y-m-d'),
            'consulta'     => $consulta,
            'resultados'   => array_map(
                static fn (ResultadoBusquedaWebDto $r): array => $r->aArreglo(),
                $resultados,
            ),
        ];
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function ejecutarSandbox(array $argumentos): array
    {
        $codigo = (string) ($argumentos['codigo'] ?? '');

        if (trim($codigo) === '') {
            throw new ApiException('El código Python no puede estar vacío', 422, 'SANDBOX_CODIGO_VACIO');
        }

        $res = $this->sandbox->ejecutarPython($codigo, (int) ($argumentos['timeout'] ?? 10));

        return [
            'exit_code' => $res->exitCode, 'stdout' => $res->stdout, 'stderr' => $res->stderr,
            'timed_out' => $res->timedOut, 'duration_ms' => $res->durationMs, 'truncated' => $res->truncated,
        ];
    }
}
