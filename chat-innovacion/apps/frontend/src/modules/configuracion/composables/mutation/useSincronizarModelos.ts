import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { sincronizarModelos } from "@/modules/configuracion/api/configuracion";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useSincronizarModelos = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (activar: boolean) => sincronizarModelos(activar),
    onSuccess: async (response) => {
      apiMessagesResponsesSuccess(response.message);
      await queryClient.invalidateQueries({ queryKey: ["catalogo-modelos"] });
      await queryClient.invalidateQueries({ queryKey: ["modelos"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useSincronizarModelos;
