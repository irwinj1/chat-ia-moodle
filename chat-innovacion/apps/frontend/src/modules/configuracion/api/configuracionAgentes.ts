import http from "@/core/api/defaultAxiosConfig";
import type {
  IAgenteAdmin,
  IAgenteVersion,
  IArchivoComportamiento,
  IGrupo,
  IResultadoImportacionAgentes,
} from "@/modules/configuracion/types/IConfiguracionAgentes";

interface IDataListResponse<T> {
  data: T[];
  total?: number;
}

interface IDataObjectResponse<T> {
  message?: string;
  data: T;
}

// ── Agentes (Administración) ────────────────────────────────────

export const fetchCatalogoAgentes = async (): Promise<IAgenteAdmin[]> => {
  const res = await http.get<IDataListResponse<IAgenteAdmin>>("/api/agentes/catalogo");
  return res.data.data;
};

export interface IAgentePayload {
  external_id?: string | null;
  nombre: string;
  descripcion: string;
  prompt_sistema: string;
  modelo_id?: number | null;
  temperatura?: number;
  max_tokens?: number | null;
  herramientas?: string[];
  archivos?: IArchivoComportamiento[];
  grupo_ids?: number[];
  activo?: boolean;
}

export const crearAgente = async (payload: IAgentePayload): Promise<IAgenteAdmin> => {
  const res = await http.post<IDataObjectResponse<IAgenteAdmin>>("/api/agentes", payload);
  return res.data.data;
};

export const cambiarEstadoAgente = async (agenteId: number, activo: boolean): Promise<{ id: number; activo: boolean }> => {
  const res = await http.patch<IDataObjectResponse<{ id: number; activo: boolean }>>(`/api/agentes/${agenteId}/estado`, {
    activo,
  });
  return res.data.data;
};

export const fetchVersionesAgente = async (agenteId: number): Promise<IAgenteVersion[]> => {
  const res = await http.get<IDataListResponse<IAgenteVersion>>(`/api/agentes/${agenteId}/versiones`);
  return res.data.data;
};

export const publicarVersionAgente = async (
  agenteId: number,
  payload: Partial<IAgentePayload>,
): Promise<IAgenteVersion> => {
  const res = await http.post<IDataObjectResponse<IAgenteVersion>>(`/api/agentes/${agenteId}/versiones`, payload);
  return res.data.data;
};

export const importarAgentes = async (payload: {
  formato: "json" | "md";
  contenido: string;
  nombre_archivo?: string | null;
  aplicar?: boolean;
  activar?: boolean;
  grupo_ids?: number[];
}): Promise<IResultadoImportacionAgentes> => {
  const res = await http.post<IDataObjectResponse<IResultadoImportacionAgentes>>("/api/agentes/importar", payload);
  return res.data.data;
};

// ── Grupos (Administración) ─────────────────────────────────────

export const fetchGrupos = async (): Promise<IGrupo[]> => {
  const res = await http.get<IDataListResponse<IGrupo>>("/api/grupos");
  return res.data.data;
};

export const crearGrupo = async (payload: {
  nombre: string;
  slug?: string;
  descripcion?: string;
  activo?: boolean;
}): Promise<IGrupo> => {
  const res = await http.post<IDataObjectResponse<IGrupo>>("/api/grupos", payload);
  return res.data.data;
};

export const actualizarGrupo = async (
  grupoId: number,
  payload: { nombre?: string; descripcion?: string | null; activo?: boolean },
): Promise<IGrupo> => {
  const res = await http.patch<IDataObjectResponse<IGrupo>>(`/api/grupos/${grupoId}`, payload);
  return res.data.data;
};

export const eliminarGrupo = async (grupoId: number): Promise<void> => {
  await http.delete(`/api/grupos/${grupoId}`);
};

export const asignarAgentesAGrupo = async (grupoId: number, agente_ids: number[]): Promise<IGrupo> => {
  const res = await http.put<IDataObjectResponse<IGrupo>>(`/api/grupos/${grupoId}/agentes`, { agente_ids });
  return res.data.data;
};

export const asignarUsuariosAGrupo = async (grupoId: number, usuario_ids: number[]): Promise<IGrupo> => {
  const res = await http.put<IDataObjectResponse<IGrupo>>(`/api/grupos/${grupoId}/usuarios`, { usuario_ids });
  return res.data.data;
};
