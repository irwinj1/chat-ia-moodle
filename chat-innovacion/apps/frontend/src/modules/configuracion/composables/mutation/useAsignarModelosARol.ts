import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { asignarModelosARol } from "@/modules/configuracion/api/configuracion";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useAsignarModelosARol = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ rol, modeloIds }: { rol: string; modeloIds: number[] }) => asignarModelosARol(rol, modeloIds),
    onSuccess: async (response, variables) => {
      apiMessagesResponsesSuccess(response.message);
      await queryClient.invalidateQueries({ queryKey: ["modelos-rol", variables.rol] });
      // Cambiar el rol cambia lo que ve en el chat quien tenga ese rol
      await queryClient.invalidateQueries({ queryKey: ["modelos"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useAsignarModelosARol;
