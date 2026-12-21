import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { updateModelo } from "@/modules/configuracion/api/configuracion";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useUpdateModelo = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, ...params }: { id: number; activo?: boolean; nombre?: string }) => updateModelo(id, params),
    onSuccess: async (response) => {
      apiMessagesResponsesSuccess(response.message);
      // El catálogo y los modelos del chat cambian a la vez: habilitar uno
      // lo hace visible de inmediato en el selector de la conversación.
      await queryClient.invalidateQueries({ queryKey: ["catalogo-modelos"] });
      await queryClient.invalidateQueries({ queryKey: ["modelos"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useUpdateModelo;
