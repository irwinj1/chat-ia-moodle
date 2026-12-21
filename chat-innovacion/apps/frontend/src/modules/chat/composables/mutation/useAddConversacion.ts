import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { addConversacion } from "@/modules/chat/api/chat";
import { apiMessagesResponsesErrorWarning } from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

/**
 * No muestra mensaje de éxito: crear una conversación es un paso intermedio
 * para empezar a escribir, no una acción que el usuario necesite confirmar.
 */
const useAddConversacion = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (params: { agente_id?: number | null; modelo_id: number; titulo?: string }) => addConversacion(params),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["conversaciones"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useAddConversacion;
