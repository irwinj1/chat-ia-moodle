<?php

namespace App\Integrations\Moodle;

interface MoodleContrato
{
    /** @return array<string, mixed> */
    public function obtenerInformacionDelSitio(string $baseUrl, string $token): array;

    /** @return array<int, array<string, mixed>> */
    public function obtenerCursosInscritos(string $baseUrl, string $token, int $moodleUserId): array;

    /** @return array<int, array<string, mixed>> */
    public function buscarCursosPorCampo(string $baseUrl, string $token, string $field, string $value): array;

    /** @return array<int, array<string, mixed>> */
    public function obtenerCategorias(string $baseUrl, string $token): array;

    /** @param array<string, int|string|bool> $curso @return array<string, mixed> */
    public function crearCurso(string $baseUrl, string $token, array $curso): array;

    /** @param array<string, int|string|bool> $curso @return array<string, mixed> */
    public function actualizarCurso(string $baseUrl, string $token, array $curso): array;

    /** @param array<int, int> $ids @return array<string, mixed> */
    public function ejecutarAccionFormatoCurso(
        string $baseUrl,
        string $token,
        int $courseId,
        string $action,
        array $ids = [],
        ?int $targetSectionId = null,
        ?int $targetCmId = null,
    ): array;

    /** @return array<int, array<string, mixed>> */
    public function obtenerForos(string $baseUrl, string $token, int $courseId): array;

    /** @return array<string, mixed> */
    public function publicarDiscusionForo(string $baseUrl, string $token, int $forumId, string $subject, string $message): array;

    /** @return array<string, mixed> */
    public function actualizarSeccion(string $baseUrl, string $token, int $courseId, int $sectionNum, ?string $name, ?string $summary): array;

    /** @return array<string, mixed> */
    public function crearEtiqueta(string $baseUrl, string $token, int $courseId, int $sectionNum, string $intro): array;

    /** @return array<string, mixed> */
    public function crearPagina(string $baseUrl, string $token, int $courseId, int $sectionNum, string $name, string $content, string $intro = ''): array;

    /** @return array<string, mixed> */
    public function crearUrl(string $baseUrl, string $token, int $courseId, int $sectionNum, string $name, string $externalUrl, string $intro = ''): array;

    /** @param array<string, int|string> $tarea @return array<string, mixed> */
    public function crearTarea(string $baseUrl, string $token, array $tarea): array;

    /** @return array<int, array<string, mixed>> */
    public function obtenerContenidosCurso(string $baseUrl, string $token, int $courseId): array;

    /** @return array<int, array<string, mixed>> */
    public function obtenerAsignaciones(string $baseUrl, string $token, int $courseId): array;

    /** @return array<int, array<string, mixed>> */
    public function obtenerEntregas(string $baseUrl, string $token, int $assignmentId): array;

    public function guardarCalificacion(
        string $baseUrl,
        string $token,
        int $assignmentId,
        int $userId,
        float $grade,
        int $attemptNumber,
    ): void;
}
