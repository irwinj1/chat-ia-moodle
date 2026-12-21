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
            if (in_array($datos['errorcode'], ['invalidtoken', 'accesstoken'], true)) {
                throw new ApiException('El token de Moodle no es válido', 422, 'MOODLE_TOKEN_INVALIDO');
            }

            throw new ApiException('Moodle rechazó la operación solicitada', 502, 'MOODLE_OPERACION_RECHAZADA');
        }

        return $datos;
    }
}
