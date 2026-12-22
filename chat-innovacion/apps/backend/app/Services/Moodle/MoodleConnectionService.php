<?php

namespace App\Services\Moodle;

use App\Exceptions\ApiException;
use App\Integrations\Moodle\MoodleContrato;
use App\Models\MntMoodleConexion;
use Illuminate\Database\Eloquent\Collection;

class MoodleConnectionService
{
    public function __construct(private readonly MoodleContrato $moodle) {}

    public function conectar(int $usuarioId, string $instanceKey, string $token): MntMoodleConexion
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $sitio = $this->moodle->obtenerInformacionDelSitio($baseUrl, $token);
        $moodleUserId = filter_var($sitio['userid'] ?? null, FILTER_VALIDATE_INT);
        $username = trim((string) ($sitio['username'] ?? ''));
        $fullname = trim((string) ($sitio['fullname'] ?? ''));

        if ($moodleUserId === false || $moodleUserId < 1 || $username === '' || $fullname === '') {
            throw new ApiException('Moodle devolvió datos de identidad incompletos', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        return MntMoodleConexion::query()->updateOrCreate(
            ['usuario_id' => $usuarioId, 'instance_key' => $instanceKey],
            [
                'moodle_user_id' => $moodleUserId,
                'username' => $username,
                'fullname' => $fullname,
                'token_encrypted' => $token,
                'status' => 'active',
                'last_validated_at' => now(),
            ],
        );
    }

    public function baseUrlAutorizada(string $instanceKey): string
    {
        return $this->resolverBaseUrl($instanceKey);
    }

    public function conexionActiva(int $usuarioId, string $instanceKey): MntMoodleConexion
    {
        $conexion = MntMoodleConexion::query()
            ->where('usuario_id', $usuarioId)
            ->where('instance_key', $instanceKey)
            ->where('status', 'active')
            ->first();

        if ($conexion === null) {
            throw new ApiException('La conexión Moodle no existe o está revocada', 404, 'MOODLE_CONEXION_NO_ENCONTRADA');
        }

        return $conexion;
    }

    /** @return array<int, array<string, mixed>> */
    public function listarCursosInscritos(int $usuarioId, string $instanceKey): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->obtenerCursosInscritos(
            $baseUrl,
            (string) $conexion->token_encrypted,
            (int) $conexion->moodle_user_id,
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function listarContenidosCurso(int $usuarioId, string $instanceKey, int $courseId): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->obtenerContenidosCurso(
            $baseUrl,
            (string) $conexion->token_encrypted,
            $courseId,
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function listarAsignaciones(int $usuarioId, string $instanceKey, int $courseId): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->obtenerAsignaciones(
            $baseUrl,
            (string) $conexion->token_encrypted,
            $courseId,
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function listarEntregas(int $usuarioId, string $instanceKey, int $courseId, int $assignmentId): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);
        $asignaciones = $this->moodle->obtenerAsignaciones(
            $baseUrl,
            (string) $conexion->token_encrypted,
            $courseId,
        );
        $perteneceAlCurso = false;

        foreach ($asignaciones as $asignacion) {
            if ((int) ($asignacion['id'] ?? 0) === $assignmentId) {
                $perteneceAlCurso = true;

                break;
            }
        }

        if (! $perteneceAlCurso) {
            throw new ApiException('La asignación no existe en el curso indicado', 404, 'MOODLE_ASIGNACION_NO_ENCONTRADA');
        }

        return $this->moodle->obtenerEntregas(
            $baseUrl,
            (string) $conexion->token_encrypted,
            $assignmentId,
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function listarCategorias(int $usuarioId, string $instanceKey): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->obtenerCategorias($baseUrl, (string) $conexion->token_encrypted);
    }

    /** @return array<int, array<string, mixed>> */
    public function listarForos(int $usuarioId, string $instanceKey, int $courseId): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->obtenerForos($baseUrl, (string) $conexion->token_encrypted, $courseId);
    }

    /** @param array<string, int|string|bool> $curso @return array<string, mixed> */
    public function actualizarCurso(int $usuarioId, string $instanceKey, array $curso): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->actualizarCurso($baseUrl, (string) $conexion->token_encrypted, $curso);
    }

    /** @param array<int, int> $ids @return array<string, mixed> */
    public function ejecutarAccionFormatoCurso(
        int $usuarioId,
        string $instanceKey,
        int $courseId,
        string $action,
        array $ids = [],
        ?int $targetSectionId = null,
        ?int $targetCmId = null,
    ): array {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->ejecutarAccionFormatoCurso(
            $baseUrl,
            (string) $conexion->token_encrypted,
            $courseId,
            $action,
            $ids,
            $targetSectionId,
            $targetCmId,
        );
    }

    /** @return array<string, mixed> */
    public function publicarDiscusionForo(int $usuarioId, string $instanceKey, int $forumId, string $subject, string $message): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->publicarDiscusionForo($baseUrl, (string) $conexion->token_encrypted, $forumId, $subject, $message);
    }

    /** @return array<string, mixed> */
    public function actualizarSeccion(int $usuarioId, string $instanceKey, int $courseId, int $sectionNum, ?string $name, ?string $summary): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->actualizarSeccion($baseUrl, (string) $conexion->token_encrypted, $courseId, $sectionNum, $name, $summary);
    }

    /** @return array<string, mixed> */
    public function crearEtiqueta(int $usuarioId, string $instanceKey, int $courseId, int $sectionNum, string $intro): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->crearEtiqueta($baseUrl, (string) $conexion->token_encrypted, $courseId, $sectionNum, $intro);
    }

    /** @return array<string, mixed> */
    public function crearPagina(int $usuarioId, string $instanceKey, int $courseId, int $sectionNum, string $name, string $content, string $intro = ''): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->crearPagina($baseUrl, (string) $conexion->token_encrypted, $courseId, $sectionNum, $name, $content, $intro);
    }

    /** @return array<string, mixed> */
    public function crearUrl(int $usuarioId, string $instanceKey, int $courseId, int $sectionNum, string $name, string $externalUrl, string $intro = ''): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->crearUrl($baseUrl, (string) $conexion->token_encrypted, $courseId, $sectionNum, $name, $externalUrl, $intro);
    }

    /** @param array<string, int|string> $tarea @return array<string, mixed> */
    public function crearTarea(int $usuarioId, string $instanceKey, array $tarea): array
    {
        $baseUrl = $this->resolverBaseUrl($instanceKey);
        $conexion = $this->conexionActiva($usuarioId, $instanceKey);

        return $this->moodle->crearTarea($baseUrl, (string) $conexion->token_encrypted, $tarea);
    }

    /** @return array<int, array{key: string, name: string}> */
    public function instanciasDisponibles(): array
    {
        $instancias = config('moodle.instances', []);

        if (! is_array($instancias)) {
            return [];
        }

        $disponibles = [];

        foreach ($instancias as $clave => $baseUrl) {
            if (
                is_string($clave)
                && preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $clave) === 1
                && is_string($baseUrl)
                && $baseUrl !== ''
            ) {
                $disponibles[] = ['key' => $clave, 'name' => $clave];
            }
        }

        return $disponibles;
    }

    /** @return Collection<int, MntMoodleConexion> */
    public function listar(int $usuarioId): Collection
    {
        return MntMoodleConexion::query()
            ->where('usuario_id', $usuarioId)
            ->orderBy('instance_key')
            ->get();
    }

    public function revocar(int $usuarioId, string $instanceKey): void
    {
        $conexion = MntMoodleConexion::query()
            ->where('usuario_id', $usuarioId)
            ->where('instance_key', $instanceKey)
            ->first();

        if ($conexion === null) {
            throw new ApiException('La conexión Moodle no existe', 404, 'MOODLE_CONEXION_NO_ENCONTRADA');
        }

        $conexion->update([
            'token_encrypted' => '',
            'status' => 'revoked',
        ]);
    }

    private function resolverBaseUrl(string $instanceKey): string
    {
        $instancias = config('moodle.instances', []);
        $baseUrl = is_array($instancias) ? ($instancias[$instanceKey] ?? null) : null;

        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            throw new ApiException('La instancia Moodle no está autorizada', 422, 'MOODLE_INSTANCIA_NO_AUTORIZADA');
        }

        $partes = parse_url($baseUrl);

        if (
            ! is_array($partes)
            || strtolower((string) ($partes['scheme'] ?? '')) !== 'https'
            || empty($partes['host'])
            || isset($partes['user'])
            || isset($partes['pass'])
            || isset($partes['query'])
            || isset($partes['fragment'])
        ) {
            throw new ApiException('La URL de la instancia Moodle no es segura', 500, 'MOODLE_CONFIGURACION_INVALIDA');
        }

        return rtrim($baseUrl, '/');
    }
}
