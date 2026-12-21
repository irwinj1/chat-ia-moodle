import http from "@/core/api/defaultAxiosConfig";
import type { IUserInfo } from "@/modules/auth/types/ILoginResponse";
import type { IApiMessagesResponseSuccessWithData, IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";

export const loginApi = async (
  data: Record<string, unknown>,
): Promise<IApiMessagesResponseSuccessWithData<IUserInfo & { token: string }>> => {
  const response = await http.post("/api/auth/login", data);
  return response.data;
};

/** Registro público: el backend fija el rol USUARIO, nunca lo manda el cliente */
/**
 * Crea la cuenta y dispara el primer código. No devuelve sesión: hay que
 * canjear el código para entrar.
 */
export const registroApi = async (data: { nombre: string; email: string }): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.post("/api/auth/registro", data);
  return response.data;
};

/** Pide el código. Responde igual exista o no la cuenta: no revela nada */
export const solicitarCodigoApi = async (email: string): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.post("/api/auth/codigo/solicitar", { email });
  return response.data;
};

export const verificarCodigoApi = async (params: {
  email: string;
  codigo: string;
}): Promise<IApiMessagesResponseSuccessWithData<IUserInfo & { token: string }>> => {
  const response = await http.post("/api/auth/codigo/verificar", params);
  return response.data;
};

export const logoutApi = async (): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.post("/api/auth/logout");
  return response.data;
};
