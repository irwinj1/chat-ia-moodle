import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { asignarModelos } from "@/modules/configuracion/api/configuracion";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useAsignarModelos = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ usuarioId, modeloIds }: { usuarioId: number; modeloIds: number[] }) =>
      asignarModelos(usuarioId, modeloIds),
    onSuccess: async (response, variables) => {
      apiMessagesResponsesSuccess(response.message);
      await queryClient.invalidateQueries({ queryKey: ["modelos-usuario", variables.usuarioId] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useAsignarModelos;
