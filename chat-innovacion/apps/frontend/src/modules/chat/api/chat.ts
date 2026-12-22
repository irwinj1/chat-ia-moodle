import http from "@/core/api/defaultAxiosConfig";
import { fetchWithPagination } from "@/shared/utils/functions/fetchWithPagination";
import type { IConversacion } from "@/modules/chat/types/IConversacion";
import type { IMensaje } from "@/modules/chat/types/IMensaje";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";
import type { IAgente } from "@/modules/chat/types/IAgente";
import type {
  IApiDataObjectResponse,
  IApiMessagesResponseSuccess,
  IApiMessagesResponseSuccessWithData,
} from "@/shared/types/IApiResponses";

export const fetchConversaciones = (page: number, per_page: number) =>
  fetchWithPagination<IConversacion>("/api/conversaciones", { page, per_page });

export const fetchConversacion = async (id: number): Promise<IApiDataObjectResponse<IConversacion>> => {
  const response = await http.get(`/api/conversaciones/${id}`);
  return response.data;
};

export const addConversacion = async (params: {
  agente_id?: number | null;
  modelo_id: number;
  titulo?: string;
}): Promise<IApiMessagesResponseSuccessWithData<IConversacion>> => {
  const response = await http.post("/api/conversaciones", params);
  return response.data;
};

export const updateConversacion = async (
  id: number,
  params: { titulo?: string; modelo_id?: number; agente_id?: number | null; archivada?: boolean },
): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.patch(`/api/conversaciones/${id}`, params);
  return response.data;
};

export const deleteConversacion = async (id: number): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.delete(`/api/conversaciones/${id}`);
  return response.data;
};

export const fetchMensajes = (conversacionId: number, page: number, per_page: number) =>
  fetchWithPagination<IMensaje>(`/api/conversaciones/${conversacionId}/mensajes`, { page, per_page });

export const fetchModelos = async (): Promise<{ data: IModeloIa[]; total: number }> => {
  const response = await http.get<{ data: IModeloIa[]; total: number }>("/api/modelos");
  return response.data;
};

export const fetchAgentes = async (): Promise<{ data: IAgente[]; total: number }> => {
  const response = await http.get<{ data: IAgente[]; total: number }>("/api/agentes");
  return response.data;
};
