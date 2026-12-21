import http from "@/core/api/defaultAxiosConfig";

export interface IEstadoLiteLlmKey {
  configured: boolean;
  required: boolean;
}

export const fetchMiLiteLlmKey = async (): Promise<{ data: IEstadoLiteLlmKey }> => {
  const response = await http.get<{ data: IEstadoLiteLlmKey }>("/api/perfil/litellm-virtual-key");
  return response.data;
};

export const actualizarMiLiteLlmKey = async (
  virtualKey: string | null,
  validar = true,
): Promise<{ message: string; data: { configured: boolean } }> => {
  const response = await http.put<{ message: string; data: { configured: boolean } }>(
    "/api/perfil/litellm-virtual-key",
    { virtual_key: virtualKey, validar },
  );
  return response.data;
};
