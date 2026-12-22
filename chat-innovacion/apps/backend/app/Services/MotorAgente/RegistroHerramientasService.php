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
            'moodle_get_categories' => ['categorias' => $this->compactarCategorias($this->moodleConexiones->listarCategorias($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos)))],
            'moodle_get_courses' => ['cursos' => $this->compactarCursos($this->moodleConexiones->listarCursosInscritos($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos)))],
            'moodle_get_course_contents' => ['contenidos' => $this->compactarContenidosCurso($this->moodleConexiones->listarContenidosCurso($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), (int) ($argumentos['course_id'] ?? 0)))],
            'moodle_get_assignments' => ['asignaciones' => $this->compactarAsignaciones($this->moodleConexiones->listarAsignaciones($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), (int) ($argumentos['course_id'] ?? 0)))],
            'moodle_get_submissions' => ['entregas' => $this->moodleConexiones->listarEntregas($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), (int) ($argumentos['course_id'] ?? 0), (int) ($argumentos['assignment_id'] ?? 0))],
            'moodle_get_forums' => ['foros' => $this->compactarForos($this->moodleConexiones->listarForos($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), (int) ($argumentos['course_id'] ?? 0)))],
            'workspace_list_files' => ['archivos' => $this->archivos->listar($usuarioId)->map(static fn ($a): array => ['id' => $a->id, 'nombre_original' => $a->nombre_original, 'tamano_bytes' => $a->tamano_bytes])->all()],
            'workspace_read_file' => ['archivo_id' => (int) ($argumentos['archivo_id'] ?? 0), 'texto' => $this->archivos->leerContenidoTexto($usuarioId, (int) ($argumentos['archivo_id'] ?? 0))],
            'memoria_buscar' => ['memorias' => $this->memorias->listar($usuarioId, $agenteId, is_string($argumentos['consulta'] ?? null) ? $argumentos['consulta'] : null)->map(static fn ($m): array => ['clave' => $m->clave, 'contenido' => $m->contenido, 'categoria' => $m->categoria])->all()],
            'memoria_guardar' => $this->guardarMemoria($usuarioId, $agenteId, $argumentos),
            'web_search' => $this->buscarEnWeb($argumentos),
            'moodle_create_course' => $this->crearCursoMoodle($usuarioId, $argumentos),
            'moodle_update_course' => $this->actualizarCursoMoodle($usuarioId, $argumentos),
            'moodle_create_section' => $this->crearSeccionMoodle($usuarioId, $argumentos),
            'moodle_update_section' => $this->actualizarSeccionMoodle($usuarioId, $argumentos),
            'moodle_manage_course_item' => $this->gestionarItemCursoMoodle($usuarioId, $argumentos),
            'moodle_add_forum_discussion' => $this->publicarEnForoMoodle($usuarioId, $argumentos),
            'moodle_add_label' => $this->agregarEtiquetaMoodle($usuarioId, $argumentos),
            'moodle_add_page' => $this->agregarPaginaMoodle($usuarioId, $argumentos),
            'moodle_add_url' => $this->agregarUrlMoodle($usuarioId, $argumentos),
            'moodle_create_assignment' => $this->crearTareaMoodle($usuarioId, $argumentos),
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
            'instance_key' => $this->resolverInstanciaMoodle($usuarioId, $argumentos), 'fullname' => (string) ($argumentos['fullname'] ?? ''),
            'shortname' => (string) ($argumentos['shortname'] ?? ''), 'category_id' => (int) ($argumentos['category_id'] ?? 0),
            'summary' => isset($argumentos['summary']) ? (string) $argumentos['summary'] : null,
        ]);
        $done = $this->moodleOperaciones->aprobarCreacion($usuarioId, (int) $op->id);

        return ['operacion_id' => $done->id, 'status' => $done->status, 'result' => $done->result];
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function actualizarCursoMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        if ($courseId < 1) {
            throw new ApiException('El ID del curso es obligatorio', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        $curso = ['id' => $courseId];
        if (isset($argumentos['fullname']) && trim((string) $argumentos['fullname']) !== '') {
            $curso['fullname'] = trim((string) $argumentos['fullname']);
        }
        if (isset($argumentos['shortname']) && trim((string) $argumentos['shortname']) !== '') {
            $curso['shortname'] = trim((string) $argumentos['shortname']);
        }
        if (isset($argumentos['category_id']) && (int) $argumentos['category_id'] > 0) {
            $curso['categoryid'] = (int) $argumentos['category_id'];
        }
        if (isset($argumentos['summary'])) {
            $curso['summary'] = (string) $argumentos['summary'];
        }
        if (isset($argumentos['visible'])) {
            $curso['visible'] = (bool) $argumentos['visible'] ? 1 : 0;
        }
        if (isset($argumentos['format']) && trim((string) $argumentos['format']) !== '') {
            $curso['format'] = trim((string) $argumentos['format']);
        }

        if (count($curso) === 1) {
            throw new ApiException('Debes indicar al menos un campo a actualizar del curso', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->actualizarCurso($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), $curso);
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function crearSeccionMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        if ($courseId < 1) {
            throw new ApiException('El ID del curso es obligatorio', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->ejecutarAccionFormatoCurso(
            $usuarioId,
            $this->resolverInstanciaMoodle($usuarioId, $argumentos),
            $courseId,
            'section_add',
            [],
            isset($argumentos['target_section_id']) ? (int) $argumentos['target_section_id'] : null,
        );
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function actualizarSeccionMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        $sectionNum = (int) ($argumentos['section_num'] ?? -1);
        $name = isset($argumentos['name']) ? trim((string) $argumentos['name']) : null;
        $summary = isset($argumentos['summary']) ? (string) $argumentos['summary'] : null;

        if ($courseId < 1 || $sectionNum < 0 || ($name === null && $summary === null)) {
            throw new ApiException('Indica course_id, section_num y al menos name o summary', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->actualizarSeccion($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), $courseId, $sectionNum, $name, $summary);
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function gestionarItemCursoMoodle(int $usuarioId, array $argumentos): array
    {
        $permitidas = ['section_hide', 'section_show', 'section_move_after', 'cm_hide', 'cm_show', 'cm_duplicate', 'cm_move'];
        $action = trim((string) ($argumentos['action'] ?? ''));
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        $rawIds = is_array($argumentos['ids'] ?? null) ? $argumentos['ids'] : [];
        $ids = array_values(array_filter(array_map('intval', $rawIds), static fn (int $id): bool => $id > 0));

        if ($courseId < 1 || ! in_array($action, $permitidas, true) || $ids === []) {
            throw new ApiException('Acción de curso no permitida o parámetros incompletos', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->ejecutarAccionFormatoCurso(
            $usuarioId,
            $this->resolverInstanciaMoodle($usuarioId, $argumentos),
            $courseId,
            $action,
            $ids,
            isset($argumentos['target_section_id']) ? (int) $argumentos['target_section_id'] : null,
            isset($argumentos['target_cm_id']) ? (int) $argumentos['target_cm_id'] : null,
        );
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function publicarEnForoMoodle(int $usuarioId, array $argumentos): array
    {
        $forumId = (int) ($argumentos['forum_id'] ?? 0);
        $subject = trim((string) ($argumentos['subject'] ?? ''));
        $message = trim((string) ($argumentos['message'] ?? ''));

        if ($forumId < 1 || $subject === '' || $message === '') {
            throw new ApiException('forum_id, subject y message son obligatorios', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->publicarDiscusionForo($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), $forumId, $subject, $message);
    }
    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function agregarEtiquetaMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        $sectionNum = (int) ($argumentos['section_num'] ?? -1);
        $intro = trim((string) ($argumentos['intro'] ?? ''));

        if ($courseId < 1 || $sectionNum < 0 || $intro === '') {
            throw new ApiException('course_id, section_num e intro son obligatorios para crear una etiqueta', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->crearEtiqueta($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), $courseId, $sectionNum, $intro);
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function agregarPaginaMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        $sectionNum = (int) ($argumentos['section_num'] ?? -1);
        $name = trim((string) ($argumentos['name'] ?? ''));
        $content = trim((string) ($argumentos['content'] ?? ''));

        if ($courseId < 1 || $sectionNum < 0 || $name === '' || $content === '') {
            throw new ApiException('course_id, section_num, name y content son obligatorios para crear una página', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->crearPagina(
            $usuarioId,
            $this->resolverInstanciaMoodle($usuarioId, $argumentos),
            $courseId,
            $sectionNum,
            $name,
            $content,
            trim((string) ($argumentos['intro'] ?? '')),
        );
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function agregarUrlMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        $sectionNum = (int) ($argumentos['section_num'] ?? -1);
        $name = trim((string) ($argumentos['name'] ?? ''));
        $url = trim((string) ($argumentos['external_url'] ?? ''));

        if ($courseId < 1 || $sectionNum < 0 || $name === '' || ! preg_match('#^https?://#i', $url)) {
            throw new ApiException('course_id, section_num, name y una external_url válida son obligatorios', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        return $this->moodleConexiones->crearUrl(
            $usuarioId,
            $this->resolverInstanciaMoodle($usuarioId, $argumentos),
            $courseId,
            $sectionNum,
            $name,
            $url,
            trim((string) ($argumentos['intro'] ?? '')),
        );
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function crearTareaMoodle(int $usuarioId, array $argumentos): array
    {
        $courseId = (int) ($argumentos['course_id'] ?? 0);
        $sectionNum = (int) ($argumentos['section_num'] ?? -1);
        $name = trim((string) ($argumentos['name'] ?? ''));
        $intro = trim((string) ($argumentos['intro'] ?? ''));

        if ($courseId < 1 || $sectionNum < 0 || $name === '' || $intro === '') {
            throw new ApiException('course_id, section_num, name e intro son obligatorios para crear una tarea', 422, 'MOODLE_DATOS_INVALIDOS');
        }

        $tarea = [
            'courseid'   => $courseId,
            'sectionnum' => $sectionNum,
            'name'       => $name,
            'intro'      => $intro,
            'maxgrade'   => max(1, (int) ($argumentos['max_grade'] ?? 100)),
            'duedate'    => max(0, (int) ($argumentos['duedate'] ?? 0)),
        ];

        return $this->moodleConexiones->crearTarea($usuarioId, $this->resolverInstanciaMoodle($usuarioId, $argumentos), $tarea);
    }

    /** @param array<string, mixed> $argumentos @return array<string, mixed> */
    private function proponerEvaluacion(int $usuarioId, array $argumentos): array
    {
        /** @var array<int, array{id: string, description: string, max_points: int|float|string}> $criteria */
        $criteria = is_array($argumentos['criteria'] ?? null) ? $argumentos['criteria'] : [];
        $ev = $this->moodleEvaluaciones->generarPropuesta($usuarioId, [
            'instance_key' => $this->resolverInstanciaMoodle($usuarioId, $argumentos), 'course_id' => (int) ($argumentos['course_id'] ?? 0),
            'assignment_id' => (int) ($argumentos['assignment_id'] ?? 0), 'submission_id' => (int) ($argumentos['submission_id'] ?? 0),
            'model_id' => (int) ($argumentos['model_id'] ?? 0), 'criteria' => $criteria,
        ]);

        return ['evaluacion_id' => $ev->id, 'status' => $ev->status, 'grade_proposed' => $ev->grade_proposed, 'nota_publicada' => false];
    }

    /**
     * Si el modelo omite `instance_key`, usa automáticamente la única conexión
     * Moodle activa del docente (o la primera disponible si existe).
     *
     * @param  array<string, mixed>  $argumentos
     */
    private function resolverInstanciaMoodle(int $usuarioId, array $argumentos): string
    {
        $clave = trim((string) ($argumentos['instance_key'] ?? ''));

        if ($clave !== '') {
            return $clave;
        }

        $activas = $this->moodleConexiones->listar($usuarioId)
            ->filter(static fn ($c): bool => $c->status === 'active')
            ->values();

        if ($activas->count() >= 1) {
            return (string) $activas->first()->instance_key;
        }

        return '';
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

    /** @param array<int, array<string, mixed>> $cursos @return array<int, array<string, mixed>> */
    private function compactarCursos(array $cursos): array
    {
        return array_map(fn (array $c): array => [
            'id'        => (int) ($c['id'] ?? 0),
            'shortname' => (string) ($c['shortname'] ?? ''),
            'fullname'  => (string) ($c['fullname'] ?? ''),
            'format'    => (string) ($c['format'] ?? ''),
            'visible'   => (bool) ($c['visible'] ?? true),
            'summary'   => $this->resumenTexto((string) ($c['summary'] ?? ''), 160),
        ], $cursos);
    }

    /** @param array<int, array<string, mixed>> $categorias @return array<int, array<string, mixed>> */
    private function compactarCategorias(array $categorias): array
    {
        return array_map(static fn (array $c): array => [
            'id'          => (int) ($c['id'] ?? 0),
            'name'        => (string) ($c['name'] ?? ''),
            'parent'      => (int) ($c['parent'] ?? 0),
            'coursecount' => (int) ($c['coursecount'] ?? 0),
        ], $categorias);
    }

    /** @param array<int, array<string, mixed>> $secciones @return array<int, array<string, mixed>> */
    private function compactarContenidosCurso(array $secciones): array
    {
        return array_map(function (array $s): array {
            $mods = is_array($s['modules'] ?? null) ? $s['modules'] : [];

            return [
                'id'      => (int) ($s['id'] ?? 0),
                'section' => (int) ($s['section'] ?? 0),
                'name'    => (string) ($s['name'] ?? ''),
                'visible' => (bool) ($s['visible'] ?? true),
                'summary' => $this->resumenTexto((string) ($s['summary'] ?? ''), 140),
                'modules' => array_map(static fn (array $m): array => [
                    'id'      => (int) ($m['id'] ?? 0),
                    'name'    => (string) ($m['name'] ?? ''),
                    'modname' => (string) ($m['modname'] ?? ''),
                    'visible' => (bool) ($m['visible'] ?? true),
                ], array_values(array_filter($mods, 'is_array'))),
            ];
        }, $secciones);
    }

    /** @param array<int, array<string, mixed>> $asignaciones @return array<int, array<string, mixed>> */
    private function compactarAsignaciones(array $asignaciones): array
    {
        return array_map(fn (array $a): array => [
            'id'      => (int) ($a['id'] ?? 0),
            'name'    => (string) ($a['name'] ?? ''),
            'duedate' => (int) ($a['duedate'] ?? 0),
            'grade'   => $a['grade'] ?? null,
            'intro'   => $this->resumenTexto((string) ($a['intro'] ?? ''), 180),
        ], $asignaciones);
    }

    /** @param array<int, array<string, mixed>> $foros @return array<int, array<string, mixed>> */
    private function compactarForos(array $foros): array
    {
        return array_map(fn (array $f): array => [
            'id'    => (int) ($f['id'] ?? 0),
            'name'  => (string) ($f['name'] ?? ''),
            'type'  => (string) ($f['type'] ?? ''),
            'intro' => $this->resumenTexto((string) ($f['intro'] ?? ''), 140),
        ], $foros);
    }

    private function resumenTexto(string $html, int $limite): string
    {
        $limpio = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return mb_strlen($limpio, 'UTF-8') > $limite
            ? mb_substr($limpio, 0, $limite, 'UTF-8') . '…'
            : $limpio;
    }
}
