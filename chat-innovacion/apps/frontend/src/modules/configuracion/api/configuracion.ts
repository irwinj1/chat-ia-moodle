import http from "@/core/api/defaultAxiosConfig";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";
import type { IApiMessagesResponseSuccess, IApiMessagesResponseSuccessWithData } from "@/shared/types/IApiResponses";

/** Resumen que devuelve la sincronización con el proxy */
export interface IResumenSincronizacion {
  nuevos: number;
  desactivados: number;
  total: number;
  activos: number;
}

/** Catálogo completo, incluidos los modelos inactivos (solo ADMIN) */
export const fetchCatalogoModelos = async (): Promise<{ data: IModeloIa[]; total: number }> => {
  const response = await http.get<{ data: IModeloIa[]; total: number }>("/api/modelos/catalogo");
  return response.data;
};

export const updateModelo = async (
  id: number,
  params: { activo?: boolean; nombre?: string },
): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.patch(`/api/modelos/${id}`, params);
  return response.data;
};

export const sincronizarModelos = async (
  activar: boolean,
): Promise<IApiMessagesResponseSuccessWithData<IResumenSincronizacion>> => {
  const response = await http.post("/api/modelos/sincronizar", { activar });
  return response.data;
};

/** Modelos que recibe todo usuario de un rol */
export const fetchModelosDeRol = async (rol: string): Promise<{ data: IModeloIa[]; total: number }> => {
  const response = await http.get<{ data: IModeloIa[]; total: number }>(`/api/roles/${rol}/modelos`);
  return response.data;
};

export const asignarModelosARol = async (rol: string, modelo_ids: number[]): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.put(`/api/roles/${rol}/modelos`, { modelo_ids });
  return response.data;
};

/** Modelos asignados a un usuario, incluidos los inactivos */
export const fetchModelosDeUsuario = async (usuarioId: number): Promise<{ data: IModeloIa[]; total: number }> => {
  const response = await http.get<{ data: IModeloIa[]; total: number }>(`/api/usuarios/${usuarioId}/modelos`);
  return response.data;
};

export const asignarModelos = async (usuarioId: number, modelo_ids: number[]): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.put(`/api/usuarios/${usuarioId}/modelos`, { modelo_ids });
  return response.data;
};
