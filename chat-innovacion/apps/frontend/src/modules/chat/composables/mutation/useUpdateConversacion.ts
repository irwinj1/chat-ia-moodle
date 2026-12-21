import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { updateConversacion } from "@/modules/chat/api/chat";
import { apiMessagesResponsesErrorWarning } from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useUpdateConversacion = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (params: { id: number; titulo?: string; modelo_id?: number; archivada?: boolean }) =>
      updateConversacion(params.id, {
        titulo: params.titulo,
        modelo_id: params.modelo_id,
        archivada: params.archivada,
      }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["conversaciones"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useUpdateConversacion;
