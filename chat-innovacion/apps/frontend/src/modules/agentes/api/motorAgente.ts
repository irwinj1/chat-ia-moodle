import http from "@/core/api/defaultAxiosConfig";
import type {
  IAprobacionEjecucion,
  IArchivoWorkspace,
  IEjecucionAgente,
  IEventoAuditoria,
  IHerramientaCatalogo,
  IMemoriaAgente,
  IResumenConsumo,
} from "@/modules/agentes/types/IAgenteMotor";

interface IDataResponse<T> {
  data: T;
}

export const fetchHerramientas = async (): Promise<IHerramientaCatalogo[]> => {
  const res = await http.get<IDataResponse<IHerramientaCatalogo[]>>("/api/herramientas");
  return res.data.data;
};

export const fetchEjecucionesAgente = async (): Promise<IEjecucionAgente[]> => {
  const res = await http.get<IDataResponse<IEjecucionAgente[]>>("/api/ejecuciones-agente");
  return res.data.data;
};

export const ejecutarAgente = async (params: {
  agente_id: number;
  modelo_id: number;
  mensaje: string;
  conversacion_id?: number;
}): Promise<IEjecucionAgente> => {
  const res = await http.post<IDataResponse<IEjecucionAgente>>("/api/ejecuciones-agente", params);
  return res.data.data;
};

export const cancelarEjecucionAgente = async (ejecucionId: number): Promise<IEjecucionAgente> => {
  const res = await http.post<IDataResponse<IEjecucionAgente>>(`/api/ejecuciones-agente/${ejecucionId}/cancelar`);
  return res.data.data;
};

export const fetchAprobaciones = async (estado?: string): Promise<IAprobacionEjecucion[]> => {
  const res = await http.get<IDataResponse<IAprobacionEjecucion[]>>("/api/aprobaciones", {
    params: estado ? { estado } : undefined,
  });
  return res.data.data;
};

export const aprobarAccionAgente = async (aprobacionId: number): Promise<IAprobacionEjecucion> => {
  const res = await http.post<IDataResponse<IAprobacionEjecucion>>(`/api/aprobaciones/${aprobacionId}/aprobar`);
  return res.data.data;
};

export const rechazarAccionAgente = async (aprobacionId: number, motivo?: string): Promise<IAprobacionEjecucion> => {
  const res = await http.post<IDataResponse<IAprobacionEjecucion>>(`/api/aprobaciones/${aprobacionId}/rechazar`, {
    motivo,
  });
  return res.data.data;
};

export const fetchArchivosWorkspace = async (): Promise<IArchivoWorkspace[]> => {
  const res = await http.get<IDataResponse<IArchivoWorkspace[]>>("/api/workspace/archivos");
  return res.data.data;
};

export const subirArchivoWorkspace = async (archivo: File, agenteId?: number): Promise<IArchivoWorkspace> => {
  const form = new FormData();
  form.append("archivo", archivo);
  if (agenteId) form.append("agente_id", String(agenteId));
  const res = await http.post<IDataResponse<IArchivoWorkspace>>("/api/workspace/archivos", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data.data;
};

export const eliminarArchivoWorkspace = async (archivoId: number): Promise<void> => {
  await http.delete(`/api/workspace/archivos/${archivoId}`);
};

export const fetchMemoriasAgente = async (q?: string): Promise<IMemoriaAgente[]> => {
  const res = await http.get<IDataResponse<IMemoriaAgente[]>>("/api/workspace/memorias", {
    params: q ? { q } : undefined,
  });
  return res.data.data;
};

export const guardarMemoriaAgente = async (params: {
  clave: string;
  contenido: string;
  categoria?: string;
}): Promise<IMemoriaAgente> => {
  const res = await http.post<IDataResponse<IMemoriaAgente>>("/api/workspace/memorias", params);
  return res.data.data;
};

export const eliminarMemoriaAgente = async (memoriaId: number): Promise<void> => {
  await http.delete(`/api/workspace/memorias/${memoriaId}`);
};

export const fetchMiConsumo = async (): Promise<IResumenConsumo> => {
  const res = await http.get<IDataResponse<IResumenConsumo>>("/api/consumo/mio");
  return res.data.data;
};

export const fetchAuditoria = async (): Promise<IEventoAuditoria[]> => {
  const res = await http.get<IDataResponse<IEventoAuditoria[]>>("/api/auditoria");
  return res.data.data;
};
