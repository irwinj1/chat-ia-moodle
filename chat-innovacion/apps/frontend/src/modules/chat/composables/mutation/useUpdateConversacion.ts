import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { updateConversacion } from "@/modules/chat/api/chat";
import { apiMessagesResponsesErrorWarning } from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useUpdateConversacion = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (params: { id: number; titulo?: string; modelo_id?: number; agente_id?: number | null; archivada?: boolean }) => {
      const payload: { titulo?: string; modelo_id?: number; agente_id?: number | null; archivada?: boolean } = {};
      if (params.titulo !== undefined) payload.titulo = params.titulo;
      if (params.modelo_id !== undefined) payload.modelo_id = params.modelo_id;
      if ("agente_id" in params) payload.agente_id = params.agente_id;
      if (params.archivada !== undefined) payload.archivada = params.archivada;

      return updateConversacion(params.id, payload);
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["conversaciones"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useUpdateConversacion;
