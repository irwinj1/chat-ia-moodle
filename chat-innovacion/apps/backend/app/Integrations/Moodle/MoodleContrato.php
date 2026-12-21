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
