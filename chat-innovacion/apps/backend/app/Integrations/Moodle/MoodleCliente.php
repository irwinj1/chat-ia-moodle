<?php

namespace App\Integrations\Moodle;

use App\Exceptions\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MoodleCliente implements MoodleContrato
{
    public function __construct(
        private readonly int $connectTimeout,
        private readonly int $timeout,
    ) {}

    /** @return array<string, mixed> */
    public function obtenerInformacionDelSitio(string $baseUrl, string $token): array
    {
        $datos = $this->ejecutar($baseUrl, $token, 'core_webservice_get_site_info');

        if (array_is_list($datos)) {
            throw new ApiException('Moodle devolvió una respuesta inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return $datos;
    }

    /** @return array<int, array<string, mixed>> */
    public function obtenerCursosInscritos(string $baseUrl, string $token, int $moodleUserId): array
    {
        $datos = $this->ejecutar($baseUrl, $token, 'core_enrol_get_users_courses', [
            'userid' => $moodleUserId,
        ]);

        if (! array_is_list($datos)) {
            throw new ApiException('Moodle devolvió una respuesta inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return $datos;
    }

    /** @return array<int, array<string, mixed>> */
    public function buscarCursosPorCampo(string $baseUrl, string $token, string $field, string $value): array
    {
        $respuesta = $this->ejecutar($baseUrl, $token, 'core_course_get_courses_by_field', [
            'field' => $field,
            'value' => $value,
        ]);
        $cursos = $respuesta['courses'] ?? null;

        if (! is_array($cursos) || ! array_is_list($cursos)) {
            throw new ApiException('Moodle devolvió una lista de cursos inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return array_values(array_filter($cursos, 'is_array'));
    }

    /** @param array<string, int|string|bool> $curso @return array<string, mixed> */
    public function crearCurso(string $baseUrl, string $token, array $curso): array
    {
        $respuesta = $this->ejecutar($baseUrl, $token, 'core_course_create_courses', [
            'courses' => [$curso],
        ]);

        if (! array_is_list($respuesta) || ! is_array($respuesta[0] ?? null)) {
            throw new ApiException('Moodle no confirmó la creación del curso', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return $respuesta[0];
    }

    /** @param array<string, int|string|bool> $curso @return array<string, mixed> */
    public function actualizarCurso(string $baseUrl, string $token, array $curso): array
    {
        $respuesta = $this->ejecutar($baseUrl, $token, 'core_course_update_courses', [
            'courses' => [$curso],
        ]);

        return ['actualizado' => true, 'warnings' => $respuesta['warnings'] ?? []];
    }

    /** @param array<int, int> $ids @return array<string, mixed> */
    public function ejecutarAccionFormatoCurso(
        string $baseUrl,
        string $token,
        int $courseId,
        string $action,
        array $ids = [],
        ?int $targetSectionId = null,
        ?int $targetCmId = null,
    ): array {
        $params = [
            'action'   => $action,
            'courseid' => $courseId,
            'ids'      => array_values($ids),
        ];

        if ($targetSectionId !== null) {
            $params['targetsectionid'] = $targetSectionId;
        }
        if ($targetCmId !== null) {
            $params['targetcmid'] = $targetCmId;
        }

        $crudo = $this->ejecutarJson($baseUrl, $token, 'core_courseformat_update_course', $params);

        if (is_string($crudo)) {
            $decodificado = json_decode($crudo, true);

            return ['accion' => $action, 'resultado' => is_array($decodificado) ? $decodificado : $crudo];
        }

        return ['accion' => $action, 'resultado' => $crudo];
    }

    /** @return array<int, array<string, mixed>> */
    public function obtenerForos(string $baseUrl, string $token, int $courseId): array
    {
        $datos = $this->ejecutar($baseUrl, $token, 'mod_forum_get_forums_by_courses', [
            'courseids' => [$courseId],
        ]);

        if (! array_is_list($datos)) {
            throw new ApiException('Moodle devolvió una lista de foros inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return array_values(array_filter($datos, 'is_array'));
    }

    /** @return array<string, mixed> */
    public function publicarDiscusionForo(string $baseUrl, string $token, int $forumId, string $subject, string $message): array
    {
        return $this->ejecutar($baseUrl, $token, 'mod_forum_add_discussion', [
            'forumid' => $forumId,
            'subject' => $subject,
            'message' => $message,
        ]);
    }

    /** @return array<string, mixed> */
    public function actualizarSeccion(string $baseUrl, string $token, int $courseId, int $sectionNum, ?string $name, ?string $summary): array
    {
        $params = [
            'courseid'   => $courseId,
            'sectionnum' => $sectionNum,
        ];
        if ($name !== null) {
            $params['name'] = $name;
        }
        if ($summary !== null) {
            $params['summary'] = $summary;
        }

        return $this->ejecutar($baseUrl, $token, 'local_ia_update_section', $params);
    }

    /** @return array<string, mixed> */
    public function crearEtiqueta(string $baseUrl, string $token, int $courseId, int $sectionNum, string $intro): array
    {
        return $this->ejecutar($baseUrl, $token, 'local_ia_add_label', [
            'courseid'   => $courseId,
            'sectionnum' => $sectionNum,
            'intro'      => $intro,
        ]);
    }

    /** @return array<string, mixed> */
    public function crearPagina(string $baseUrl, string $token, int $courseId, int $sectionNum, string $name, string $content, string $intro = ''): array
    {
        return $this->ejecutar($baseUrl, $token, 'local_ia_add_page', [
            'courseid'   => $courseId,
            'sectionnum' => $sectionNum,
            'name'       => $name,
            'intro'      => $intro,
            'content'    => $content,
        ]);
    }

    /** @return array<string, mixed> */
    public function crearUrl(string $baseUrl, string $token, int $courseId, int $sectionNum, string $name, string $externalUrl, string $intro = ''): array
    {
        return $this->ejecutar($baseUrl, $token, 'local_ia_add_url', [
            'courseid'    => $courseId,
            'sectionnum'  => $sectionNum,
            'name'        => $name,
            'externalurl' => $externalUrl,
            'intro'       => $intro,
        ]);
    }

    /** @param array<string, int|string> $tarea @return array<string, mixed> */
    public function crearTarea(string $baseUrl, string $token, array $tarea): array
    {
        return $this->ejecutar($baseUrl, $token, 'local_ia_create_assignment', $tarea);
    }

    /** @return array<int, array<string, mixed>> */
    public function obtenerCategorias(string $baseUrl, string $token): array
    {
        $datos = $this->ejecutar($baseUrl, $token, 'core_course_get_categories');

        if (! array_is_list($datos)) {
            throw new ApiException('Moodle devolvió una lista de categorías inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return array_values(array_filter($datos, 'is_array'));
    }

    /** @return array<int, array<string, mixed>> */
    public function obtenerContenidosCurso(string $baseUrl, string $token, int $courseId): array
    {
        $datos = $this->ejecutar($baseUrl, $token, 'core_course_get_contents', [
            'courseid' => $courseId,
        ]);

        if (! array_is_list($datos)) {
            throw new ApiException('Moodle devolvió una estructura de curso inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return array_values(array_filter($datos, 'is_array'));
    }

    /** @return array<int, array<string, mixed>> */
    public function obtenerAsignaciones(string $baseUrl, string $token, int $courseId): array
    {
        $respuesta = $this->ejecutar($baseUrl, $token, 'mod_assign_get_assignments', [
            'courseids' => [$courseId],
        ]);
        $cursos = $respuesta['courses'] ?? null;

        if (! is_array($cursos) || ! array_is_list($cursos)) {
            throw new ApiException('Moodle devolvió una lista de cursos inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        foreach ($cursos as $curso) {
            if (! is_array($curso) || (int) ($curso['id'] ?? 0) !== $courseId) {
                continue;
            }

            $asignaciones = $curso['assignments'] ?? null;

            if (! is_array($asignaciones) || ! array_is_list($asignaciones)) {
                throw new ApiException('Moodle devolvió una lista de asignaciones inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
            }

            return array_values(array_filter($asignaciones, 'is_array'));
        }

        return [];
    }

    /** @return array<int, array<string, mixed>> */
    public function obtenerEntregas(string $baseUrl, string $token, int $assignmentId): array
    {
        $respuesta = $this->ejecutar($baseUrl, $token, 'mod_assign_get_submissions', [
            'assignmentids' => [$assignmentId],
        ]);
        $asignaciones = $respuesta['assignments'] ?? null;

        if (! is_array($asignaciones) || ! array_is_list($asignaciones)) {
            throw new ApiException('Moodle devolvió una lista de asignaciones inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        foreach ($asignaciones as $asignacion) {
            if (! is_array($asignacion) || (int) ($asignacion['assignmentid'] ?? 0) !== $assignmentId) {
                continue;
            }

            $entregas = $asignacion['submissions'] ?? null;

            if (! is_array($entregas) || ! array_is_list($entregas)) {
                throw new ApiException('Moodle devolvió una lista de entregas inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
            }

            return array_values(array_filter($entregas, 'is_array'));
        }

        return [];
    }

    /**
     * Publica una calificación aprobada por el docente en Moodle 5.x.
     */
    public function guardarCalificacion(
        string $baseUrl,
        string $token,
        int $assignmentId,
        int $userId,
        float $grade,
        int $attemptNumber,
    ): void {
        $this->ejecutarSinResultado($baseUrl, $token, 'mod_assign_save_grade', [
            'assignmentid' => $assignmentId,
            'userid' => $userId,
            'grade' => $grade,
            'attemptnumber' => $attemptNumber,
            'addattempt' => false,
            'workflowstate' => 'released',
            'applytoall' => false,
            'plugindata' => [],
            'advancedgradingdata' => [],
        ]);
    }

    /** @param array<string, mixed> $parametros @return array<mixed> */
    private function ejecutar(string $baseUrl, string $token, string $funcion, array $parametros = []): array
    {
        $datos = $this->ejecutarJson($baseUrl, $token, $funcion, $parametros);

        if (! is_array($datos)) {
            throw new ApiException('Moodle devolvió una respuesta inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return $datos;
    }

    /** @param array<string, mixed> $parametros */
    private function ejecutarSinResultado(string $baseUrl, string $token, string $funcion, array $parametros): void
    {
        if ($this->ejecutarJson($baseUrl, $token, $funcion, $parametros) !== null) {
            throw new ApiException('Moodle devolvió una respuesta inesperada', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }
    }

    /** @param array<string, mixed> $parametros */
    private function ejecutarJson(string $baseUrl, string $token, string $funcion, array $parametros): mixed
    {
        try {
            $respuesta = Http::asForm()
                ->acceptJson()
                ->withOptions(['allow_redirects' => false])
                ->connectTimeout($this->connectTimeout)
                ->timeout($this->timeout)
                ->post(rtrim($baseUrl, '/') . '/webservice/rest/server.php', array_merge([
                    'wstoken' => $token,
                    'wsfunction' => $funcion,
                    'moodlewsrestformat' => 'json',
                ], $parametros));
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con Moodle', 502, 'MOODLE_NO_DISPONIBLE');
        }

        if (! $respuesta->successful()) {
            throw new ApiException('Moodle no está disponible o rechazó la solicitud', 502, 'MOODLE_NO_DISPONIBLE');
        }

        $datos = $respuesta->json();

        if (is_array($datos) && isset($datos['errorcode'])) {
            $errorCode = (string) $datos['errorcode'];
            $errorMsg = (string) ($datos['message'] ?? '');

            if (in_array($errorCode, ['invalidtoken', 'accesstoken'], true)) {
                $mensaje = str_starts_with(trim($token), 'pat_')
                    ? 'Ese token es un Personal Access Token (pat_...) de la REST API v2 de Moodle, que todavía no soporta cursos, tareas ni entregas. Genera un token de Servicios Web (32 caracteres) en Moodle: Preferencias → Llaves de seguridad (o Administración del sitio → Servidor → Servicios web → Administrar tokens).'
                    : 'El token de Moodle no es válido';

                throw new ApiException($mensaje, 422, 'MOODLE_TOKEN_INVALIDO');
            }

            if (
                in_array($errorCode, ['accessexception', 'invalidrecord', 'dml_missing_record_exception'], true)
                || str_contains(strtolower($errorMsg), 'cannot find data record')
                || str_contains(strtolower($errorMsg), 'not allowed')
                || str_contains(strtolower($errorMsg), 'does not exist')
            ) {
                $extra = str_starts_with($funcion, 'local_ia_')
                    ? ' Instala el plugin `local_ia_moodle` incluido en `moodle-plugin/local_ia_moodle/` y habilita el servicio «Asistente IA Institucional».'
                    : ' Habilita esa función en el Servicio Externo del token en Moodle (Administración del sitio → Servidor → Servicios web → Servicios externos).';

                throw new ApiException(
                    "La función Moodle `{$funcion}` no está habilitada o autorizada para tu token actual.{$extra}",
                    422,
                    'MOODLE_FUNCION_NO_HABILITADA',
                );
            }

            throw new ApiException('Moodle rechazó la operación solicitada', 502, 'MOODLE_OPERACION_RECHAZADA');
        }

        return $datos;
    }
}
