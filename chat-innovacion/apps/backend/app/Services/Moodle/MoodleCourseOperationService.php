<?php

namespace App\Services\Moodle;

use App\Exceptions\ApiException;
use App\Integrations\Moodle\MoodleContrato;
use App\Models\MntMoodleOperacion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use JsonException;

class MoodleCourseOperationService
{
    public function __construct(
        private readonly MoodleConnectionService $connections,
        private readonly MoodleContrato $moodle,
    ) {}

    /** @return Collection<int, MntMoodleOperacion> */
    public function listar(int $usuarioId): Collection
    {
        return MntMoodleOperacion::query()
            ->where('usuario_id', $usuarioId)
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    public function rechazar(int $usuarioId, int $operacionId): MntMoodleOperacion
    {
        $operacion = MntMoodleOperacion::query()
            ->where('usuario_id', $usuarioId)
            ->whereKey($operacionId)
            ->first();

        if ($operacion === null) {
            throw new ApiException('La operación Moodle no existe', 404, 'MOODLE_OPERACION_NO_ENCONTRADA');
        }

        if (! in_array($operacion->status, [MntMoodleOperacion::STATUS_PENDING, MntMoodleOperacion::STATUS_FAILED], true)) {
            throw new ApiException('La operación no se puede rechazar en su estado actual', 409, 'MOODLE_OPERACION_ESTADO_INVALIDO');
        }

        $operacion->update([
            'status' => MntMoodleOperacion::STATUS_REJECTED,
        ]);

        return $operacion->fresh();
    }

    /** @param array{instance_key: string, fullname: string, shortname: string, category_id: int, summary?: string|null, visible?: bool, format?: string} $input */
    public function prepararCreacion(int $usuarioId, array $input): MntMoodleOperacion
    {
        $instanceKey = $input['instance_key'];
        $this->connections->baseUrlAutorizada($instanceKey);
        $this->connections->conexionActiva($usuarioId, $instanceKey);

        $plan = [
            'fullname' => trim($input['fullname']),
            'shortname' => trim($input['shortname']),
            'categoryid' => (int) $input['category_id'],
            'summary' => trim((string) ($input['summary'] ?? '')),
            'format' => (string) ($input['format'] ?? 'topics'),
            'visible' => (bool) ($input['visible'] ?? true),
        ];

        try {
            $clave = hash('sha256', $usuarioId . '|' . $instanceKey . '|' . json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } catch (JsonException $exception) {
            throw new ApiException('No se pudo preparar el plan de creación', 500, 'MOODLE_PLAN_INVALIDO');
        }

        return MntMoodleOperacion::query()->firstOrCreate(
            ['idempotency_key' => $clave],
            [
                'usuario_id' => $usuarioId,
                'instance_key' => $instanceKey,
                'operation_type' => 'create_course',
                'payload' => $plan,
                'status' => MntMoodleOperacion::STATUS_PENDING,
            ],
        );
    }

    public function aprobarCreacion(int $usuarioId, int $operacionId): MntMoodleOperacion
    {
        $operacion = DB::transaction(function () use ($usuarioId, $operacionId): MntMoodleOperacion {
            $operacion = MntMoodleOperacion::query()
                ->where('usuario_id', $usuarioId)
                ->whereKey($operacionId)
                ->lockForUpdate()
                ->first();

            if ($operacion === null) {
                throw new ApiException('La operación Moodle no existe', 404, 'MOODLE_OPERACION_NO_ENCONTRADA');
            }

            if ($operacion->status === MntMoodleOperacion::STATUS_COMPLETED) {
                return $operacion;
            }

            if ($operacion->status === MntMoodleOperacion::STATUS_EXECUTING) {
                throw new ApiException('La operación ya se está procesando', 409, 'MOODLE_OPERACION_EN_PROCESO');
            }

            if (! in_array($operacion->status, [MntMoodleOperacion::STATUS_PENDING, MntMoodleOperacion::STATUS_FAILED], true)) {
                throw new ApiException('La operación no se puede aprobar en su estado actual', 409, 'MOODLE_OPERACION_ESTADO_INVALIDO');
            }

            $operacion->update([
                'status' => MntMoodleOperacion::STATUS_EXECUTING,
                'approved_by' => $usuarioId,
                'approved_at' => now(),
                'error_code' => null,
            ]);

            return $operacion->fresh();
        });

        if ($operacion->status === MntMoodleOperacion::STATUS_COMPLETED) {
            return $operacion;
        }

        try {
            $conexion = $this->connections->conexionActiva($usuarioId, $operacion->instance_key);
            $baseUrl = $this->connections->baseUrlAutorizada($operacion->instance_key);
            $token = (string) $conexion->token_encrypted;
            $plan = $this->payload($operacion);

            $existentes = $this->moodle->buscarCursosPorCampo($baseUrl, $token, 'shortname', (string) $plan['shortname']);
            $cursoExistente = $existentes[0] ?? null;

            if (is_array($cursoExistente)) {
                if (
                    (string) ($cursoExistente['fullname'] ?? '') !== (string) $plan['fullname']
                    || (int) ($cursoExistente['categoryid'] ?? 0) !== (int) $plan['categoryid']
                ) {
                    throw new ApiException('Ya existe un curso con ese shortname y datos distintos', 409, 'MOODLE_CURSO_DUPLICADO');
                }

                $curso = $cursoExistente;
            } else {
                $curso = $this->moodle->crearCurso($baseUrl, $token, [
                    'fullname' => (string) $plan['fullname'],
                    'shortname' => (string) $plan['shortname'],
                    'categoryid' => (int) $plan['categoryid'],
                    'summary' => (string) $plan['summary'],
                    'format' => (string) $plan['format'],
                    'visible' => (bool) $plan['visible'],
                ]);
            }

            if (! isset($curso['id']) || ! is_numeric($curso['id'])) {
                throw new ApiException('Moodle no devolvió el identificador del curso creado', 502, 'MOODLE_RESPUESTA_INVALIDA');
            }

            $operacion->update([
                'status' => MntMoodleOperacion::STATUS_COMPLETED,
                'result' => [
                    'id' => (int) $curso['id'],
                    'shortname' => (string) ($curso['shortname'] ?? $plan['shortname']),
                    'fullname' => (string) ($curso['fullname'] ?? $plan['fullname']),
                    'categoryid' => (int) ($curso['categoryid'] ?? $plan['categoryid']),
                ],
            ]);
        } catch (ApiException $exception) {
            $operacion->update([
                'status' => MntMoodleOperacion::STATUS_FAILED,
                'error_code' => $exception->codigo,
            ]);

            throw $exception;
        }

        return $operacion->fresh();
    }

    /** @return array{fullname: string, shortname: string, categoryid: int, summary: string, format: string, visible: bool} */
    private function payload(MntMoodleOperacion $operacion): array
    {
        $datos = $operacion->getAttribute('payload');

        if (! is_array($datos)) {
            throw new ApiException('El plan guardado no es válido', 500, 'MOODLE_PLAN_INVALIDO');
        }

        $fullname = $datos['fullname'] ?? null;
        $shortname = $datos['shortname'] ?? null;
        $categoryId = $datos['categoryid'] ?? null;
        $summary = $datos['summary'] ?? null;
        $format = $datos['format'] ?? null;
        $visible = $datos['visible'] ?? null;

        if (
            ! is_string($fullname)
            || ! is_string($shortname)
            || ! is_numeric($categoryId)
            || ! is_string($summary)
            || ! is_string($format)
            || ! is_bool($visible)
        ) {
            throw new ApiException('El plan guardado está incompleto', 500, 'MOODLE_PLAN_INVALIDO');
        }

        return [
            'fullname' => $fullname,
            'shortname' => $shortname,
            'categoryid' => (int) $categoryId,
            'summary' => $summary,
            'format' => $format,
            'visible' => $visible,
        ];
    }
}
