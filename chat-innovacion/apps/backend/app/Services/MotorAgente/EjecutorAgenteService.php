<?php

namespace App\Services\MotorAgente;

use App\Exceptions\ApiException;
use App\Integrations\ProxyIa\Dto\LlamadaHerramientaDto;
use App\Integrations\ProxyIa\Dto\RespuestaAgenteDto;
use App\Integrations\ProxyIa\ProxyIaContrato;
use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\CtlModeloIa;
use App\Models\MntAprobacionEjecucion;
use App\Models\MntConversacion;
use App\Models\MntEjecucionAgente;
use App\Models\MntEjecucionHerramienta;
use App\Models\MntMensaje;
use App\Models\MntMoodleConexion;
use App\Services\Agente\AgenteService;
use App\Services\Auditoria\AuditoriaService;
use App\Services\ModeloIa\ModeloIaService;
use App\Services\ProxyIa\LiteLlmVirtualKeyService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class EjecutorAgenteService
{
    public function __construct(
        private readonly ProxyIaContrato $proxy,
        private readonly ModeloIaService $modelos,
        private readonly AgenteService $agentes,
        private readonly LiteLlmVirtualKeyService $virtualKeys,
        private readonly RegistroHerramientasService $registro,
        private readonly AuditoriaService $auditoria,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function listarHerramientas(): array
    {
        return array_values($this->registro->catalogoService()->catalogo());
    }

    /** @return Collection<int, MntEjecucionAgente> */
    public function listarEjecuciones(int $usuarioId): Collection
    {
        return MntEjecucionAgente::query()->where('usuario_id', $usuarioId)
            ->with(['agente:id,nombre', 'modelo:id,nombre'])->orderByDesc('id')->limit(50)->get();
    }

    public function verEjecucion(int $usuarioId, int $ejecucionId): MntEjecucionAgente
    {
        $ejecucion = MntEjecucionAgente::query()->where('usuario_id', $usuarioId)->whereKey($ejecucionId)
            ->with(['agente:id,nombre', 'modelo:id,nombre', 'pasos', 'aprobaciones'])->first();

        if ($ejecucion === null) {
            throw new ApiException('La ejecución del agente no existe', 404, 'EJECUCION_NO_ENCONTRADA');
        }

        return $ejecucion;
    }

    /** @return Collection<int, MntAprobacionEjecucion> */
    public function listarAprobaciones(int $usuarioId, ?string $estado = null): Collection
    {
        $query = MntAprobacionEjecucion::query()->where('usuario_id', $usuarioId)->orderByDesc('id');

        if ($estado !== null && trim($estado) !== '') {
            $query->where('estado', trim($estado));
        }

        return $query->limit(50)->get();
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $mensajesIniciales
     */
    public function ejecutar(
        int $usuarioId,
        int $agenteId,
        int $modeloId,
        string $mensajeEntrada,
        ?int $conversacionId = null,
        ?array $mensajesIniciales = null,
    ): MntEjecucionAgente {
        $agente = $this->agentes->autorizar($usuarioId, $agenteId);
        $modelo = $this->modelos->autorizar($usuarioId, $modeloId);
        $virtualKey = $this->virtualKeys->paraUsuario($usuarioId);
        $this->verificarCuotaDiaria($usuarioId);

        if ($conversacionId !== null && ! MntConversacion::query()->where('usuario_id', $usuarioId)->whereKey($conversacionId)->exists()) {
            throw new ApiException('La conversación no existe', 404, 'CONVERSACION_NO_ENCONTRADA');
        }

        $version = $agente->versionActiva;
        $permitidas = $this->herramientasPermitidas($agente, $version);
        $notasSistema = $this->notasContextoHerramientas($usuarioId, $permitidas);

        if ($mensajesIniciales !== null && $mensajesIniciales !== []) {
            $mensajes = $this->acotarHistorialParaHerramientas($mensajesIniciales, $modelo);

            if ($notasSistema !== '') {
                array_splice($mensajes, max(0, count($mensajes) - 1), 0, [[
                    'role'    => 'system',
                    'content' => $notasSistema,
                ]]);
            }
        } else {
            $prompt = $this->agentes->promptEfectivo($agente, $version);

            if ($notasSistema !== '') {
                $prompt = trim($prompt) !== '' ? "{$prompt}\n\n{$notasSistema}" : $notasSistema;
            }

            $mensajes = trim($prompt) !== '' ? [['role' => 'system', 'content' => $prompt]] : [];
            $mensajes[] = ['role' => 'user', 'content' => $mensajeEntrada];
        }

        $ejecucion = MntEjecucionAgente::query()->create([
            'usuario_id' => $usuarioId, 'conversacion_id' => $conversacionId,
            'agente_id' => $agente->id, 'version_agente_id' => $version?->id, 'modelo_id' => $modelo->id,
            'estado' => MntEjecucionAgente::ESTADO_EN_EJECUCION,
            'mensaje_entrada' => $mensajeEntrada, 'mensajes_contexto' => $mensajes, 'iniciado_at' => now(),
        ]);

        $this->auditoria->registrar($usuarioId, 'agente.ejecucion.iniciada', 'ejecucion_agente', $ejecucion->id, [
            'agente_id' => $agente->id, 'version_agente_id' => $version?->id, 'modelo_id' => $modelo->id,
        ]);

        return $this->continuarBucle($ejecucion, $agente, $version, $modelo, $virtualKey);
    }

    /**
     * Genera notas de contexto seguras (sin tokens ni secretos) para que el
     * modelo conozca las fechas actuales o claves de instancias Moodle activas.
     *
     * @param  array<int, string>  $permitidas
     */
    private function notasContextoHerramientas(int $usuarioId, array $permitidas): string
    {
        $notas = [];

        if (in_array('web_search', $permitidas, true)) {
            $notas[] = 'Fecha actual: ' . now()->format('Y-m-d') . '. Si necesitas datos recientes o versiones actuales, usa la herramienta web_search.';
        }

        $usaMoodle = false;
        foreach ($permitidas as $herramienta) {
            if (str_starts_with($herramienta, 'moodle_')) {
                $usaMoodle = true;

                break;
            }
        }

        if ($usaMoodle) {
            $conexiones = MntMoodleConexion::query()
                ->where('usuario_id', $usuarioId)
                ->where('status', 'active')
                ->orderBy('instance_key')
                ->get(['instance_key', 'username', 'fullname']);

            if ($conexiones->isNotEmpty()) {
                $lista = $conexiones->map(static fn (MntMoodleConexion $c): string => sprintf(
                    'instance_key="%s" (usuario: %s, nombre: %s)',
                    $c->instance_key,
                    $c->username,
                    $c->fullname,
                ))->implode('; ');

                $notas[] = "Conexiones Moodle activas del docente autenticado: {$lista}. "
                    . 'Usa siempre ese instance_key al invocar herramientas moodle_* sin pedir tokens al usuario.';
            } else {
                $notas[] = 'El docente autenticado no tiene ninguna conexión Moodle activa en este momento. '
                    . 'Si solicita consultar o modificar Moodle, indícale que primero conecte su cuenta desde el botón «Conectar Moodle» en la barra lateral.';
            }
        }

        return implode("\n\n", $notas);
    }

    /**
     * En modelos locales Ollama, acota el historial previo para evitar prompts
     * excesivos junto a los esquemas de herramientas (previene PROXY_TIMEOUT).
     *
     * @param  array<int, array<string, mixed>>  $mensajes
     * @return array<int, array<string, mixed>>
     */
    private function acotarHistorialParaHerramientas(array $mensajes, CtlModeloIa $modelo): array
    {
        if (! str_starts_with(strtolower($modelo->clave_modelo), 'ollama/') || count($mensajes) <= 8) {
            return $mensajes;
        }

        $sistema = [];
        $conversacion = [];

        foreach ($mensajes as $idx => $m) {
            if ($idx === 0 && ($m['role'] ?? '') === 'system') {
                $sistema[] = $m;
            } else {
                $conversacion[] = $m;
            }
        }

        return array_merge($sistema, array_slice($conversacion, -6));
    }

    public function cancelar(int $usuarioId, int $ejecucionId): MntEjecucionAgente
    {
        $ejecucion = MntEjecucionAgente::query()->where('usuario_id', $usuarioId)->whereKey($ejecucionId)->first();

        if ($ejecucion === null) {
            throw new ApiException('La ejecución del agente no existe', 404, 'EJECUCION_NO_ENCONTRADA');
        }

        if (in_array($ejecucion->estado, [MntEjecucionAgente::ESTADO_COMPLETADA, MntEjecucionAgente::ESTADO_FALLIDA, MntEjecucionAgente::ESTADO_CANCELADA], true)) {
            return $ejecucion->load(['agente:id,nombre', 'modelo:id,nombre', 'pasos', 'aprobaciones']);
        }

        Cache::put("ejecucion_agente_cancelar:{$ejecucion->id}", true, 600);

        DB::transaction(static function () use ($ejecucion, $usuarioId): void {
            MntAprobacionEjecucion::query()
                ->where('ejecucion_id', $ejecucion->id)
                ->where('estado', MntAprobacionEjecucion::ESTADO_PENDIENTE)
                ->update([
                    'estado' => MntAprobacionEjecucion::ESTADO_RECHAZADA,
                    'resuelto_por' => $usuarioId,
                    'resuelto_at' => now(),
                    'motivo_rechazo' => 'Ejecución cancelada por el usuario',
                ]);
            $ejecucion->update(['estado' => MntEjecucionAgente::ESTADO_CANCELADA, 'finalizado_at' => now()]);
        });

        $this->auditoria->registrar($usuarioId, 'agente.ejecucion.cancelada', 'ejecucion_agente', $ejecucion->id);

        return $ejecucion->fresh(['agente:id,nombre', 'modelo:id,nombre', 'pasos', 'aprobaciones']);
    }

    public function rechazarAccion(int $usuarioId, int $aprobacionId, ?string $motivo = null): MntAprobacionEjecucion
    {
        $aprobacion = MntAprobacionEjecucion::query()->where('usuario_id', $usuarioId)->whereKey($aprobacionId)->first();

        if ($aprobacion === null) {
            throw new ApiException('La solicitud de aprobación no existe', 404, 'APROBACION_NO_ENCONTRADA');
        }

        if ($aprobacion->estado !== MntAprobacionEjecucion::ESTADO_PENDIENTE) {
            throw new ApiException('La solicitud de aprobación ya fue resuelta', 409, 'APROBACION_YA_RESUELTA');
        }

        $motivoLimpio = $motivo !== null && trim($motivo) !== '' ? trim($motivo) : 'Rechazada por el docente';

        DB::transaction(static function () use ($aprobacion, $usuarioId, $motivoLimpio): void {
            $aprobacion->update(['estado' => MntAprobacionEjecucion::ESTADO_RECHAZADA, 'resuelto_por' => $usuarioId, 'resuelto_at' => now(), 'motivo_rechazo' => $motivoLimpio]);
            MntEjecucionHerramienta::query()->where('aprobacion_id', $aprobacion->id)->update(['estado' => MntEjecucionHerramienta::ESTADO_RECHAZADA]);
            MntEjecucionAgente::query()->whereKey($aprobacion->ejecucion_id)->update([
                'estado' => MntEjecucionAgente::ESTADO_COMPLETADA,
                'respuesta_final' => "Acción {$aprobacion->herramienta_nombre} rechazada por el usuario: {$motivoLimpio}",
                'finalizado_at' => now(),
            ]);
        });

        $this->auditoria->registrar($usuarioId, 'agente.aprobacion.rechazada', 'aprobacion_ejecucion', $aprobacion->id, [
            'ejecucion_id' => $aprobacion->ejecucion_id, 'herramienta' => $aprobacion->herramienta_nombre,
        ]);

        $ejecucionActualizada = MntEjecucionAgente::query()->find($aprobacion->ejecucion_id);
        if ($ejecucionActualizada !== null) {
            $this->publicarEnConversacion($ejecucionActualizada, (string) $ejecucionActualizada->respuesta_final, MntMensaje::ESTADO_COMPLETO);
        }

        return $aprobacion->fresh(['ejecucion']);
    }

    public function aprobarAccion(int $usuarioId, int $aprobacionId): MntAprobacionEjecucion
    {
        $aprobacion = DB::transaction(function () use ($usuarioId, $aprobacionId): MntAprobacionEjecucion {
            $aprobacion = MntAprobacionEjecucion::query()->where('usuario_id', $usuarioId)->whereKey($aprobacionId)->lockForUpdate()->first();

            if ($aprobacion === null) {
                throw new ApiException('La solicitud de aprobación no existe', 404, 'APROBACION_NO_ENCONTRADA');
            }

            if ($aprobacion->estado !== MntAprobacionEjecucion::ESTADO_PENDIENTE) {
                throw new ApiException('La solicitud de aprobación ya fue resuelta', 409, 'APROBACION_YA_RESUELTA');
            }

            $aprobacion->update(['estado' => MntAprobacionEjecucion::ESTADO_APROBADA, 'resuelto_por' => $usuarioId, 'resuelto_at' => now()]);

            return $aprobacion->fresh();
        });

        $ejecucion = MntEjecucionAgente::query()->findOrFail($aprobacion->ejecucion_id);
        $inicio = microtime(true);

        try {
            $rawArgs = $aprobacion->getAttribute('argumentos');
            $resultado = $this->registro->ejecutar($usuarioId, (int) $ejecucion->agente_id, $aprobacion->herramienta_nombre, is_array($rawArgs) ? $rawArgs : []);
            $duracionMs = (int) round((microtime(true) - $inicio) * 1000);

            $aprobacion->update(['estado' => MntAprobacionEjecucion::ESTADO_EJECUTADA, 'resultado' => $resultado]);
            MntEjecucionHerramienta::query()->where('aprobacion_id', $aprobacion->id)->update([
                'estado' => MntEjecucionHerramienta::ESTADO_EJECUTADA, 'resultado' => $resultado, 'duracion_ms' => $duracionMs,
            ]);

            $this->auditoria->registrar($usuarioId, 'agente.aprobacion.aprobada', 'aprobacion_ejecucion', $aprobacion->id, [
                'ejecucion_id' => $ejecucion->id, 'herramienta' => $aprobacion->herramienta_nombre,
            ]);

            $rawCtx = $ejecucion->getAttribute('mensajes_contexto');
            $mensajes = is_array($rawCtx) ? $rawCtx : [];
            $mensajes[] = ['role' => 'tool', 'tool_call_id' => $aprobacion->tool_call_id, 'content' => (string) json_encode($resultado, JSON_UNESCAPED_UNICODE)];
            $ejecucion->update(['estado' => MntEjecucionAgente::ESTADO_EN_EJECUCION, 'mensajes_contexto' => $mensajes]);

            $agente = CtlAgente::query()->findOrFail($ejecucion->agente_id);
            $version = $ejecucion->version_agente_id !== null ? CtlAgenteVersion::query()->find($ejecucion->version_agente_id) : $agente->versionActiva;
            $modelo = CtlModeloIa::query()->findOrFail($ejecucion->modelo_id);

            // Tras ejecutar la herramienta aprobada, se deshabilitan tools para que
            // el modelo confirme el resultado sin volver a solicitar la misma acción.
            $ejecucionFinal = $this->continuarBucle($ejecucion->fresh(), $agente, $version, $modelo, $this->virtualKeys->paraUsuario($usuarioId), true);

            if ($ejecucionFinal->estado === MntEjecucionAgente::ESTADO_COMPLETADA && trim((string) $ejecucionFinal->respuesta_final) !== '') {
                $this->publicarEnConversacion($ejecucionFinal, (string) $ejecucionFinal->respuesta_final, MntMensaje::ESTADO_COMPLETO);
            }
        } catch (ApiException $e) {
            $aprobacion->update(['estado' => MntAprobacionEjecucion::ESTADO_FALLIDA, 'resultado' => ['error' => $e->codigo]]);
            MntEjecucionHerramienta::query()->where('aprobacion_id', $aprobacion->id)->update(['estado' => MntEjecucionHerramienta::ESTADO_ERROR, 'codigo_error' => $e->codigo]);
            $ejecucion->update(['estado' => MntEjecucionAgente::ESTADO_FALLIDA, 'codigo_error' => $e->codigo, 'finalizado_at' => now()]);
            $this->publicarEnConversacion($ejecucion, "No se pudo ejecutar la acción aprobada (`{$aprobacion->herramienta_nombre}`): {$e->getMessage()}", MntMensaje::ESTADO_ERROR);

            throw $e;
        }

        return $aprobacion->fresh(['ejecucion']);
    }

    private function publicarEnConversacion(MntEjecucionAgente $ejecucion, string $contenido, string $estado): void
    {
        if ($ejecucion->conversacion_id === null || trim($contenido) === '') {
            return;
        }

        MntMensaje::query()->create([
            'conversacion_id'   => $ejecucion->conversacion_id,
            'rol'               => MntMensaje::ROL_ASISTENTE,
            'contenido'         => $contenido,
            'modelo_id'         => $ejecucion->modelo_id,
            'version_agente_id' => $ejecucion->version_agente_id,
            'id_peticion_proxy' => $ejecucion->id_peticion_proxy,
            'estado'            => $estado,
        ]);

        MntConversacion::query()->whereKey($ejecucion->conversacion_id)->update(['updated_at' => now()]);
    }

    private function continuarBucle(
        MntEjecucionAgente $ejecucion,
        CtlAgente $agente,
        ?CtlAgenteVersion $version,
        CtlModeloIa $modelo,
        ?string $virtualKey,
        bool $forzarRespuestaFinal = false,
    ): MntEjecucionAgente {
        $maxIter = max(1, (int) config('chat.agente_max_iteraciones', 6));
        $maxTools = max(1, (int) config('chat.agente_max_llamadas_tool', 10));
        $timeout = max(10, (int) config('chat.agente_timeout_segundos', 180));
        $inicio = microtime(true);

        $permitidas = $this->herramientasPermitidas($agente, $version);
        $esquemas = $this->registro->catalogoService()->esquemasOpenAi($permitidas);
        $temp = (float) ($version->temperatura ?? $agente->temperatura ?? config('chat.temperatura_por_defecto', 0.7));
        $maxTokens = $version->max_tokens ?? $agente->max_tokens;
        $rawMensajes = $ejecucion->getAttribute('mensajes_contexto');
        /** @var array<int, array<string, mixed>> $mensajes */
        $mensajes = is_array($rawMensajes) ? $rawMensajes : [];
        $detenerHerramientas = $forzarRespuestaFinal;
        /** @var array<string, true> $firmasFallidas */
        $firmasFallidas = [];

        try {
            while ($ejecucion->iteraciones < $maxIter) {
                if ((bool) Cache::get("ejecucion_agente_cancelar:{$ejecucion->id}", false)) {
                    $ejecucion->update(['estado' => MntEjecucionAgente::ESTADO_CANCELADA, 'finalizado_at' => now()]);

                    return $ejecucion->fresh(['agente:id,nombre', 'modelo:id,nombre', 'pasos', 'aprobaciones']);
                }

                if ((microtime(true) - $inicio) > $timeout) {
                    throw new ApiException('La ejecución del agente excedió el tiempo máximo permitido', 504, 'AGENTE_TIMEOUT');
                }

                // En la última iteración o tras un error no recuperable (ej. token Moodle vencido),
                // se omiten los esquemas de tools para forzar una respuesta final clara al usuario.
                $esUltimaIteracion = ($ejecucion->iteraciones >= $maxIter - 1) && $ejecucion->llamadas_herramienta > 0;
                $esquemasTurno = ($detenerHerramientas || $esUltimaIteracion) ? [] : $esquemas;

                $respuesta = $this->llamarModelo($modelo, $mensajes, $esquemasTurno, $temp, $maxTokens, $virtualKey);
                $ejecucion->iteraciones++;
                $ejecucion->tokens_prompt += $respuesta->uso->tokensPrompt ?? 0;
                $ejecucion->tokens_respuesta += $respuesta->uso->tokensRespuesta ?? 0;
                $ejecucion->id_peticion_proxy = $respuesta->idPeticion ?? $ejecucion->id_peticion_proxy;

                if ($respuesta->llamadas === []) {
                    $mensajes[] = ['role' => 'assistant', 'content' => $respuesta->contenido];
                    $ejecucion->update([
                        'estado' => MntEjecucionAgente::ESTADO_COMPLETADA, 'respuesta_final' => $respuesta->contenido,
                        'mensajes_contexto' => $mensajes, 'iteraciones' => $ejecucion->iteraciones,
                        'tokens_prompt' => $ejecucion->tokens_prompt, 'tokens_respuesta' => $ejecucion->tokens_respuesta,
                        'id_peticion_proxy' => $ejecucion->id_peticion_proxy, 'finalizado_at' => now(),
                    ]);
                    $this->auditoria->registrar((int) $ejecucion->usuario_id, 'agente.ejecucion.completada', 'ejecucion_agente', $ejecucion->id, [
                        'iteraciones' => $ejecucion->iteraciones, 'llamadas_herramienta' => $ejecucion->llamadas_herramienta,
                    ]);

                    return $ejecucion->fresh(['agente:id,nombre', 'modelo:id,nombre', 'pasos', 'aprobaciones']);
                }

                $mensajes[] = [
                    'role' => 'assistant', 'content' => $respuesta->contenido !== '' ? $respuesta->contenido : null,
                    'tool_calls' => array_map(static fn (LlamadaHerramientaDto $ll): array => [
                        'id' => $ll->id, 'type' => 'function',
                        'function' => ['name' => $ll->nombre, 'arguments' => (string) json_encode($ll->argumentos, JSON_UNESCAPED_UNICODE)],
                    ], $respuesta->llamadas),
                ];

                foreach ($respuesta->llamadas as $llamada) {
                    if ($ejecucion->llamadas_herramienta >= $maxTools) {
                        throw new ApiException('La ejecución alcanzó el límite máximo de llamadas a herramientas', 422, 'AGENTE_LIMITE_HERRAMIENTAS');
                    }

                    $ejecucion->llamadas_herramienta++;

                    if ($this->procesarLlamada($ejecucion, $llamada, $permitidas, $mensajes, $firmasFallidas, $detenerHerramientas)) {
                        $ejecucion->update([
                            'estado' => MntEjecucionAgente::ESTADO_ESPERANDO_APROBACION, 'mensajes_contexto' => $mensajes,
                            'iteraciones' => $ejecucion->iteraciones, 'llamadas_herramienta' => $ejecucion->llamadas_herramienta,
                            'tokens_prompt' => $ejecucion->tokens_prompt, 'tokens_respuesta' => $ejecucion->tokens_respuesta,
                            'id_peticion_proxy' => $ejecucion->id_peticion_proxy,
                        ]);

                        return $ejecucion->fresh(['agente:id,nombre', 'modelo:id,nombre', 'pasos', 'aprobaciones']);
                    }
                }

                $ejecucion->save();
            }

            throw new ApiException('La ejecución alcanzó el límite máximo de iteraciones sin respuesta final', 422, 'AGENTE_LIMITE_ITERACIONES');
        } catch (ApiException $e) {
            $ejecucion->update(['estado' => MntEjecucionAgente::ESTADO_FALLIDA, 'codigo_error' => $e->codigo, 'mensajes_contexto' => $mensajes, 'finalizado_at' => now()]);

            throw $e;
        } catch (Throwable $e) {
            Log::error('Fallo inesperado ejecutando agente', ['ejecucion_id' => $ejecucion->id, 'exception' => $e::class]);
            $ejecucion->update(['estado' => MntEjecucionAgente::ESTADO_FALLIDA, 'codigo_error' => 'AGENTE_ERROR_INTERNO', 'finalizado_at' => now()]);

            throw new ApiException('No se pudo completar la ejecución del agente', 500, 'AGENTE_ERROR_INTERNO');
        }
    }

    /**
     * @param  array<int, string>  $permitidas
     * @param  array<int, array<string, mixed>>  $mensajes
     * @param  array<string, true>  $firmasFallidas
     */
    private function procesarLlamada(
        MntEjecucionAgente $ejecucion,
        LlamadaHerramientaDto $llamada,
        array $permitidas,
        array &$mensajes,
        array &$firmasFallidas,
        bool &$detenerHerramientas,
    ): bool {
        $catalogo = $this->registro->catalogoService();
        $prohibida = $catalogo->esProhibida($llamada->nombre);
        $def = $catalogo->definicion($llamada->nombre);

        if ($prohibida || $def === null || ! in_array($llamada->nombre, $permitidas, true)) {
            $codigo = $prohibida ? 'HERRAMIENTA_PROHIBIDA' : 'HERRAMIENTA_NO_AUTORIZADA';
            MntEjecucionHerramienta::query()->create([
                'ejecucion_id' => $ejecucion->id, 'tool_call_id' => $llamada->id, 'herramienta_nombre' => $llamada->nombre,
                'tipo_herramienta' => $def['tipo'] ?? CatalogoHerramientasService::TIPO_PROHIBIDA,
                'argumentos' => $llamada->argumentos, 'resultado' => ['bloqueada' => true, 'codigo' => $codigo],
                'estado' => MntEjecucionHerramienta::ESTADO_BLOQUEADA, 'codigo_error' => $codigo,
            ]);
            $this->auditoria->registrar((int) $ejecucion->usuario_id, 'agente.herramienta.bloqueada', 'ejecucion_agente', $ejecucion->id, [
                'herramienta' => $llamada->nombre, 'codigo' => $codigo,
            ]);
            $mensajes[] = ['role' => 'tool', 'tool_call_id' => $llamada->id, 'content' => (string) json_encode(['error' => $codigo], JSON_UNESCAPED_UNICODE)];

            return false;
        }

        if ($def['requiere_aprobacion']) {
            $aprobacion = MntAprobacionEjecucion::query()->create([
                'usuario_id' => $ejecucion->usuario_id, 'ejecucion_id' => $ejecucion->id,
                'herramienta_nombre' => $llamada->nombre, 'tool_call_id' => $llamada->id,
                'resumen' => $catalogo->resumenAprobacion($llamada->nombre, $llamada->argumentos),
                'argumentos' => $llamada->argumentos, 'estado' => MntAprobacionEjecucion::ESTADO_PENDIENTE,
            ]);
            MntEjecucionHerramienta::query()->create([
                'ejecucion_id' => $ejecucion->id, 'aprobacion_id' => $aprobacion->id, 'tool_call_id' => $llamada->id,
                'herramienta_nombre' => $llamada->nombre, 'tipo_herramienta' => $def['tipo'],
                'argumentos' => $llamada->argumentos, 'estado' => MntEjecucionHerramienta::ESTADO_ESPERANDO_APROBACION,
            ]);
            $this->auditoria->registrar((int) $ejecucion->usuario_id, 'agente.aprobacion.solicitada', 'aprobacion_ejecucion', $aprobacion->id, [
                'ejecucion_id' => $ejecucion->id, 'herramienta' => $llamada->nombre,
            ]);

            return true;
        }

        $inicio = microtime(true);
        $firma = $llamada->nombre . ':' . json_encode($llamada->argumentos, JSON_UNESCAPED_UNICODE);

        try {
            $resultado = $this->registro->ejecutar((int) $ejecucion->usuario_id, (int) $ejecucion->agente_id, $llamada->nombre, $llamada->argumentos);
            MntEjecucionHerramienta::query()->create([
                'ejecucion_id' => $ejecucion->id, 'tool_call_id' => $llamada->id, 'herramienta_nombre' => $llamada->nombre,
                'tipo_herramienta' => $def['tipo'], 'argumentos' => $llamada->argumentos, 'resultado' => $resultado,
                'estado' => MntEjecucionHerramienta::ESTADO_EJECUTADA, 'duracion_ms' => (int) round((microtime(true) - $inicio) * 1000),
            ]);
            $mensajes[] = ['role' => 'tool', 'tool_call_id' => $llamada->id, 'content' => (string) json_encode($resultado, JSON_UNESCAPED_UNICODE)];
        } catch (ApiException $e) {
            MntEjecucionHerramienta::query()->create([
                'ejecucion_id' => $ejecucion->id, 'tool_call_id' => $llamada->id, 'herramienta_nombre' => $llamada->nombre,
                'tipo_herramienta' => $def['tipo'], 'argumentos' => $llamada->argumentos, 'resultado' => ['error' => $e->codigo],
                'estado' => MntEjecucionHerramienta::ESTADO_ERROR, 'duracion_ms' => (int) round((microtime(true) - $inicio) * 1000), 'codigo_error' => $e->codigo,
            ]);

            $esErrorNoRecuperable = in_array($e->codigo, [
                'MOODLE_TOKEN_INVALIDO',
                'MOODLE_CONEXION_NO_ENCONTRADA',
                'MOODLE_NO_DISPONIBLE',
                'MOODLE_INSTANCIA_NO_AUTORIZADA',
                'MOODLE_FUNCION_NO_HABILITADA',
            ], true) || isset($firmasFallidas[$firma]);

            $firmasFallidas[$firma] = true;

            $payloadError = ['error' => $e->codigo, 'message' => $e->getMessage()];

            if ($esErrorNoRecuperable) {
                $detenerHerramientas = true;
                $payloadError['no_reintentar'] = true;
                $payloadError['instruccion'] = 'No vuelvas a invocar esta herramienta. Explica claramente el error al usuario y cómo resolverlo (por ejemplo, actualizar su token en «Conectar Moodle» si el servidor Moodle lo invalidó o reinició).';
            }

            $mensajes[] = ['role' => 'tool', 'tool_call_id' => $llamada->id, 'content' => (string) json_encode($payloadError, JSON_UNESCAPED_UNICODE)];
        }

        return false;
    }

    /** @param array<int, array<string, mixed>> $mensajes @param array<int, array<string, mixed>> $esquemas */
    private function llamarModelo(CtlModeloIa $modelo, array $mensajes, array $esquemas, float $temp, ?int $maxTokens, ?string $virtualKey): RespuestaAgenteDto
    {
        if (! str_starts_with(strtolower($modelo->clave_modelo), 'ollama/')) {
            return $this->proxy->completarConHerramientas($modelo->clave_modelo, $mensajes, $esquemas, $temp, $maxTokens, $virtualKey);
        }

        $limite = max(1, (int) config('services.proxy_ia.ollama_max_concurrency', 2));
        $lock = null;

        for ($slot = 1; $slot <= $limite; $slot++) {
            $candidato = Cache::lock("ollama_concurrency_slot_{$slot}", 180);

            if ($candidato->get()) {
                $lock = $candidato;

                break;
            }
        }

        if ($lock === null) {
            throw new ApiException('El modelo local está ocupado atendiendo otras solicitudes; intenta en unos segundos', 503, 'OLLAMA_CONCURRENCIA_MAXIMA');
        }

        try {
            return $this->proxy->completarConHerramientas($modelo->clave_modelo, $mensajes, $esquemas, $temp, $maxTokens, $virtualKey);
        } finally {
            $lock->release();
        }
    }

    /** @return array<int, string> */
    private function herramientasPermitidas(CtlAgente $agente, ?CtlAgenteVersion $version): array
    {
        $raw = $version !== null ? $version->getAttribute('herramientas') : $agente->getAttribute('herramientas');

        if (! is_array($raw)) {
            return [];
        }

        $limpias = [];

        foreach ($raw as $item) {
            if (is_string($item) && trim($item) !== '') {
                $limpias[] = trim($item);
            }
        }

        return $limpias;
    }

    private function verificarCuotaDiaria(int $usuarioId): void
    {
        $tope = (int) config('chat.tokens_diarios_por_usuario');

        if ($tope <= 0) {
            return;
        }

        $inicioDia = now()->startOfDay();
        $chatTokens = (int) MntMensaje::query()
            ->whereIn('conversacion_id', MntConversacion::query()->where('usuario_id', $usuarioId)->select('id'))
            ->where('created_at', '>=', $inicioDia)->sum('tokens_respuesta');
        $agenteTokens = (int) MntEjecucionAgente::query()->where('usuario_id', $usuarioId)->where('created_at', '>=', $inicioDia)->sum('tokens_respuesta');

        if (($chatTokens + $agenteTokens) >= $tope) {
            throw new ApiException('Alcanzaste el límite de uso diario, intenta mañana', 429, 'CUOTA_AGOTADA');
        }
    }
}
