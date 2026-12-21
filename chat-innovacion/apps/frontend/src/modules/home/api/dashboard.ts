import http from "@/core/api/defaultAxiosConfig";

export interface IDashboardKpis {
  usuarios_activos: number;
  solicitudes_pendientes: number;
  solicitudes_rechazadas: number;
  conversaciones_total: number;
  conversaciones_7d: number;
  mensajes_hoy: number;
  tokens_hoy: number;
  tokens_7d: number;
  modelos_activos: number;
  modelos_total: number;
  agentes_activos: number;
  ejecuciones_agente_hoy: number;
  aprobaciones_agente_pendientes: number;
}

export interface ISolicitudPendienteResumen {
  id: number;
  nombre: string;
  email: string;
  creado_en: string | null;
}

export interface IConsumoModeloResumen {
  id: number;
  nombre: string;
  clave_modelo: string;
  mensajes: number;
  tokens: number;
}

export interface IDistribucionRolResumen {
  id: number;
  codigo: string;
  nombre: string;
  usuarios: number;
}

export interface IEventoAuditoriaResumen {
  id: number;
  usuario_id: number | null;
  accion: string;
  recurso_tipo: string;
  recurso_id: string | null;
  creado_en: string | null;
}

export interface IDashboardResumen {
  kpis: IDashboardKpis;
  solicitudes_pendientes: ISolicitudPendienteResumen[];
  consumo_por_modelo: IConsumoModeloResumen[];
  distribucion_roles: IDistribucionRolResumen[];
  eventos_recientes: IEventoAuditoriaResumen[];
}

export const fetchDashboardResumen = async (): Promise<{ data: IDashboardResumen }> => {
  const response = await http.get<{ data: IDashboardResumen }>("/api/dashboard/resumen");
  return response.data;
};
