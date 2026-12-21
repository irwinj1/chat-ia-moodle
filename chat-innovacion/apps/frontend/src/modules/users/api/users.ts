import http from "@/core/api/defaultAxiosConfig";
import { fetchWithPagination } from "@/shared/utils/functions/fetchWithPagination";
import type {
  EstadoRegistro,
  IAprobarSolicitudPayload,
  IPermisoItem,
  IRolDetalle,
  IUser,
} from "@/modules/users/types/IUser";
import type {
  IApiDataObjectResponse,
  IApiMessagesResponseSuccess,
  IApiMessagesResponseSuccessWithData,
} from "@/shared/types/IApiResponses";

export const fetchUsers = (
  page: number,
  per_page: number,
  search: string,
  estado_registro?: EstadoRegistro | "",
) =>
  fetchWithPagination<IUser>("/api/usuarios", {
    page,
    per_page,
    search,
    ...(estado_registro ? { estado_registro } : {}),
  });

export const fetchUser = async (id: number | null): Promise<IApiDataObjectResponse<IUser>> => {
  const response = await http.get(`/api/usuarios/${id}`);
  return response.data;
};

export const addUser = async (params: FormData): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.post("/api/usuarios", params, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return response.data;
};

export const updateUser = async (id: number, params: FormData): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.post(`/api/usuarios/${id}`, params, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return response.data;
};

export const deleteUser = async (id: number): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.delete(`/api/usuarios/${id}`);
  return response.data;
};

export const aprobarSolicitudUsuario = async (
  id: number,
  payload: IAprobarSolicitudPayload,
): Promise<IApiMessagesResponseSuccessWithData<IUser>> => {
  const response = await http.post(`/api/usuarios/${id}/aprobar`, payload);
  return response.data;
};

export const rechazarSolicitudUsuario = async (
  id: number,
  motivo?: string | null,
): Promise<IApiMessagesResponseSuccessWithData<IUser>> => {
  const response = await http.post(`/api/usuarios/${id}/rechazar`, { motivo: motivo || null });
  return response.data;
};

export const fetchRoles = async (): Promise<{ data: IRolDetalle[]; total: number }> => {
  const response = await http.get<{ data: IRolDetalle[]; total: number }>("/api/roles");
  return response.data;
};

export const fetchPermisos = async (): Promise<{ data: IPermisoItem[]; total: number }> => {
  const response = await http.get<{ data: IPermisoItem[]; total: number }>("/api/permisos");
  return response.data;
};

export const crearRol = async (payload: {
  nombre: string;
  codigo?: string;
  descripcion?: string | null;
  permiso_ids?: number[];
}): Promise<IApiMessagesResponseSuccessWithData<IRolDetalle>> => {
  const response = await http.post("/api/roles", payload);
  return response.data;
};

export const actualizarRol = async (
  id: number,
  payload: {
    nombre?: string;
    descripcion?: string | null;
    activo?: boolean;
    permiso_ids?: number[];
  },
): Promise<IApiMessagesResponseSuccessWithData<IRolDetalle>> => {
  const response = await http.patch(`/api/roles/${id}`, payload);
  return response.data;
};

export const eliminarRol = async (id: number): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.delete(`/api/roles/${id}`);
  return response.data;
};
