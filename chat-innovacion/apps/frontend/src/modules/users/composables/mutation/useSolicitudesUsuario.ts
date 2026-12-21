import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { aprobarSolicitudUsuario, rechazarSolicitudUsuario } from "@/modules/users/api/users";
import type { IAprobarSolicitudPayload } from "@/modules/users/types/IUser";
import {
  apiMessagesResponsesErrorWarning,
  apiMessagesResponsesSuccess,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

export const useAprobarSolicitud = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: IAprobarSolicitudPayload }) =>
      aprobarSolicitudUsuario(id, payload),
    onSuccess: async (data) => {
      apiMessagesResponsesSuccess(data.message);
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["users"] }),
        queryClient.invalidateQueries({ queryKey: ["dashboard-resumen"] }),
      ]);
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export const useRechazarSolicitud = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, motivo }: { id: number; motivo?: string | null }) =>
      rechazarSolicitudUsuario(id, motivo),
    onSuccess: async (data) => {
      apiMessagesResponsesSuccess(data.message);
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["users"] }),
        queryClient.invalidateQueries({ queryKey: ["dashboard-resumen"] }),
      ]);
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};
