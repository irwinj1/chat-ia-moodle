<?php

namespace App\Services\Auditoria;

use App\Models\MntConversacion;
use App\Models\MntEjecucionAgente;
use App\Models\MntEventoAuditoria;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use App\Traits\Paginable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Registro centralizado de auditoría y resumen de consumo personal.
 * Nunca persiste tokens, secretos, contraseñas ni claves virtuales.
 */
class AuditoriaService
{
    use Paginable;

    private const PATRON_SECRETO = '/token|secret|password|passwd|api[_-]?key|virtual[_-]?key|credential|authorization|cookie|wstoken|private[_-]?key/i';

    /** @param array<string, mixed> $metadatos */
    public function registrar(
        ?int $usuarioId,
        string $accion,
        string $recursoTipo,
        string|int|null $recursoId = null,
        array $metadatos = [],
    ): MntEventoAuditoria {
        return MntEventoAuditoria::query()->create([
            'usuario_id'   => $usuarioId,
            'accion'       => $accion,
            'recurso_tipo' => $recursoTipo,
            'recurso_id'   => $recursoId !== null ? (string) $recursoId : null,
            'metadatos'    => $this->sanitizar($metadatos),
            'created_at'   => now(),
        ]);
    }

    /**
     * @return array{data: Collection<int, MntEventoAuditoria>, total: int}
     */
    public function paginarEventos(int $actorId, int $page, int $perPage, ?string $accion = null, bool $soloPropios = true): array
    {
        $actor = MntUsuario::query()->find($actorId);
        $puedeVerTodos = $actor !== null && $actor->tienePermiso(\App\Models\CtlPermiso::AUDITORIA_VER_TODOS);

        $query = MntEventoAuditoria::query()->orderByDesc('id');

        if ($soloPropios || ! $puedeVerTodos) {
            $query->where('usuario_id', $actorId);
        }

        if ($accion !== null && trim($accion) !== '') {
            $query->where('accion', trim($accion));
        }

        return $this->paginarQuery($query, $page, $perPage);
    }

    /**
     * Resumen del consumo propio de tokens y ejecuciones de agentes.
     *
     * @return array{
     *   tokens_hoy: int,
     *   limite_diario_tokens: int,
     *   tokens_prompt_total: int,
     *   tokens_respuesta_total: int,
     *   ejecuciones_agente_total: int,
     *   ejecuciones_agente_hoy: int
     * }
     */
    public function resumenConsumoUsuario(int $usuarioId): array
    {
        $inicioDia = now()->startOfDay();
        $conversaciones = MntConversacion::query()->where('usuario_id', $usuarioId)->select('id');

        $tokensChatHoy = (int) MntMensaje::query()
            ->whereIn('conversacion_id', $conversaciones)
            ->where('created_at', '>=', $inicioDia)
            ->sum('tokens_respuesta');

        $tokensChatPrompt = (int) MntMensaje::query()
            ->whereIn('conversacion_id', $conversaciones)
            ->sum('tokens_prompt');

        $tokensChatRespuesta = (int) MntMensaje::query()
            ->whereIn('conversacion_id', $conversaciones)
            ->sum('tokens_respuesta');

        $tokensAgenteHoy = (int) MntEjecucionAgente::query()
            ->where('usuario_id', $usuarioId)
            ->where('created_at', '>=', $inicioDia)
            ->sum('tokens_respuesta');

        $tokensAgentePrompt = (int) MntEjecucionAgente::query()
            ->where('usuario_id', $usuarioId)
            ->sum('tokens_prompt');

        $tokensAgenteRespuesta = (int) MntEjecucionAgente::query()
            ->where('usuario_id', $usuarioId)
            ->sum('tokens_respuesta');

        return [
            'tokens_hoy'               => $tokensChatHoy + $tokensAgenteHoy,
            'limite_diario_tokens'     => (int) config('chat.tokens_diarios_por_usuario', 0),
            'tokens_prompt_total'      => $tokensChatPrompt + $tokensAgentePrompt,
            'tokens_respuesta_total'   => $tokensChatRespuesta + $tokensAgenteRespuesta,
            'ejecuciones_agente_total' => MntEjecucionAgente::query()->where('usuario_id', $usuarioId)->count(),
            'ejecuciones_agente_hoy'   => MntEjecucionAgente::query()
                ->where('usuario_id', $usuarioId)
                ->where('created_at', '>=', $inicioDia)
                ->count(),
        ];
    }

    /**
     * @param  array<mixed>  $datos
     * @return array<mixed>
     */
    private function sanitizar(array $datos): array
    {
        $limpio = [];

        foreach ($datos as $clave => $valor) {
            if (is_string($clave) && preg_match(self::PATRON_SECRETO, $clave) === 1) {
                $limpio[$clave] = '[REDACTADO]';

                continue;
            }

            if (is_array($valor)) {
                $limpio[$clave] = $this->sanitizar($valor);
            } elseif (is_scalar($valor) || $valor === null) {
                $limpio[$clave] = $valor;
            }
        }

        return $limpio;
    }
}
