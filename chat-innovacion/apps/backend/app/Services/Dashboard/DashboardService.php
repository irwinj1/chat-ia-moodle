<?php

namespace App\Services\Dashboard;

use App\Models\CtlAgente;
use App\Models\CtlModeloIa;
use App\Models\CtlPermiso;
use App\Models\CtlRol;
use App\Models\MntAprobacionEjecucion;
use App\Models\MntConversacion;
use App\Models\MntEjecucionAgente;
use App\Models\MntEventoAuditoria;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use Illuminate\Support\Facades\DB;

/**
 * Métricas reales e indicadores operativos para el Dashboard en Inicio.
 */
class DashboardService
{
    /** @return array<string, mixed> */
    public function resumen(int $actorId): array
    {
        $actor = MntUsuario::query()->findOrFail($actorId);
        $inicioDia = now()->startOfDay();
        $hace7Dias = now()->subDays(6)->startOfDay();

        $usuariosActivos = MntUsuario::query()
            ->where('activo', true)
            ->where('estado_registro', MntUsuario::ESTADO_APROBADO)
            ->count();

        $solicitudesPendientesCount = MntUsuario::query()
            ->where('estado_registro', MntUsuario::ESTADO_PENDIENTE)
            ->count();

        $solicitudesRechazadasCount = MntUsuario::query()
            ->where('estado_registro', MntUsuario::ESTADO_RECHAZADO)
            ->count();

        $conversacionesTotal = MntConversacion::query()->count();
        $conversaciones7d = MntConversacion::query()->where('created_at', '>=', $hace7Dias)->count();
        $mensajesHoy = MntMensaje::query()->where('created_at', '>=', $inicioDia)->count();

        $tokensHoyChat = (int) MntMensaje::query()
            ->where('created_at', '>=', $inicioDia)
            ->selectRaw('COALESCE(SUM(COALESCE(tokens_prompt, 0) + COALESCE(tokens_respuesta, 0)), 0) as total')
            ->value('total');

        $tokensHoyAgente = (int) MntEjecucionAgente::query()
            ->where('created_at', '>=', $inicioDia)
            ->selectRaw('COALESCE(SUM(COALESCE(tokens_prompt, 0) + COALESCE(tokens_respuesta, 0)), 0) as total')
            ->value('total');

        $tokens7dChat = (int) MntMensaje::query()
            ->where('created_at', '>=', $hace7Dias)
            ->selectRaw('COALESCE(SUM(COALESCE(tokens_prompt, 0) + COALESCE(tokens_respuesta, 0)), 0) as total')
            ->value('total');

        $tokens7dAgente = (int) MntEjecucionAgente::query()
            ->where('created_at', '>=', $hace7Dias)
            ->selectRaw('COALESCE(SUM(COALESCE(tokens_prompt, 0) + COALESCE(tokens_respuesta, 0)), 0) as total')
            ->value('total');

        $modelosActivos = CtlModeloIa::query()->where('activo', true)->count();
        $modelosTotal = CtlModeloIa::query()->count();
        $agentesActivos = CtlAgente::query()->where('activo', true)->count();
        $ejecucionesHoy = MntEjecucionAgente::query()->where('created_at', '>=', $inicioDia)->count();
        $aprobacionesAgentePendientes = MntAprobacionEjecucion::query()
            ->where('estado', MntAprobacionEjecucion::ESTADO_PENDIENTE)
            ->count();

        $puedeVerUsuarios = $actor->tieneAlgunPermiso([
            CtlPermiso::USUARIOS_VER,
            CtlPermiso::USUARIOS_APROBAR,
            CtlPermiso::USUARIOS_EDITAR,
        ]);

        $solicitudesPendientes = $puedeVerUsuarios
            ? MntUsuario::query()
                ->where('estado_registro', MntUsuario::ESTADO_PENDIENTE)
                ->orderBy('created_at')
                ->limit(10)
                ->get(['id', 'nombre', 'email', 'created_at'])
                ->map(static fn (MntUsuario $u): array => [
                    'id'        => $u->id,
                    'nombre'    => $u->nombre,
                    'email'     => $u->email,
                    'creado_en' => $u->created_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        $consumoPorModelo = DB::table('mnt_mensaje')
            ->join('ctl_modelo_ia', 'ctl_modelo_ia.id', '=', 'mnt_mensaje.modelo_id')
            ->where('mnt_mensaje.created_at', '>=', $hace7Dias)
            ->where('mnt_mensaje.rol', MntMensaje::ROL_ASISTENTE)
            ->groupBy('ctl_modelo_ia.id', 'ctl_modelo_ia.nombre', 'ctl_modelo_ia.clave_modelo')
            ->select([
                'ctl_modelo_ia.id',
                'ctl_modelo_ia.nombre',
                'ctl_modelo_ia.clave_modelo',
                DB::raw('COUNT(mnt_mensaje.id) as mensajes'),
                DB::raw('COALESCE(SUM(COALESCE(mnt_mensaje.tokens_prompt, 0) + COALESCE(mnt_mensaje.tokens_respuesta, 0)), 0) as tokens'),
            ])
            ->orderByDesc('tokens')
            ->limit(6)
            ->get()
            ->map(static fn ($row): array => [
                'id'           => (int) $row->id,
                'nombre'       => (string) $row->nombre,
                'clave_modelo' => (string) $row->clave_modelo,
                'mensajes'     => (int) $row->mensajes,
                'tokens'       => (int) $row->tokens,
            ])
            ->all();

        $distribucionRoles = CtlRol::query()
            ->withCount('usuarios')
            ->where('activo', true)
            ->orderByDesc('usuarios_count')
            ->get()
            ->map(static fn (CtlRol $r): array => [
                'id'       => $r->id,
                'codigo'   => $r->codigo,
                'nombre'   => $r->nombre,
                'usuarios' => (int) $r->usuarios_count,
            ])
            ->all();

        $puedeVerAuditoriaGlobal = $actor->tienePermiso(CtlPermiso::AUDITORIA_VER_TODOS);
        $queryAuditoria = MntEventoAuditoria::query()->orderByDesc('id')->limit(10);
        if (! $puedeVerAuditoriaGlobal) {
            $queryAuditoria->where('usuario_id', $actorId);
        }

        $eventosRecientes = $queryAuditoria->get()->map(static fn (MntEventoAuditoria $e): array => [
            'id'           => $e->id,
            'usuario_id'   => $e->usuario_id,
            'accion'       => $e->accion,
            'recurso_tipo' => $e->recurso_tipo,
            'recurso_id'   => $e->recurso_id,
            'creado_en'    => $e->created_at?->toIso8601String(),
        ])->all();

        return [
            'kpis' => [
                'usuarios_activos'               => $usuariosActivos,
                'solicitudes_pendientes'         => $solicitudesPendientesCount,
                'solicitudes_rechazadas'         => $solicitudesRechazadasCount,
                'conversaciones_total'           => $conversacionesTotal,
                'conversaciones_7d'              => $conversaciones7d,
                'mensajes_hoy'                   => $mensajesHoy,
                'tokens_hoy'                     => $tokensHoyChat + $tokensHoyAgente,
                'tokens_7d'                      => $tokens7dChat + $tokens7dAgente,
                'modelos_activos'                => $modelosActivos,
                'modelos_total'                  => $modelosTotal,
                'agentes_activos'                => $agentesActivos,
                'ejecuciones_agente_hoy'         => $ejecucionesHoy,
                'aprobaciones_agente_pendientes' => $aprobacionesAgentePendientes,
            ],
            'solicitudes_pendientes' => $solicitudesPendientes,
            'consumo_por_modelo'     => $consumoPorModelo,
            'distribucion_roles'     => $distribucionRoles,
            'eventos_recientes'      => $eventosRecientes,
        ];
    }
}
