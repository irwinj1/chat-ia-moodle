import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { deleteConversacion } from "@/modules/chat/api/chat";
import type { IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useDeleteConversacion = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (id: number) => deleteConversacion(id),
    onSuccess: async (data: IApiMessagesResponseSuccess) => {
      apiMessagesResponsesSuccess(data.message);
      await queryClient.invalidateQueries({ queryKey: ["conversaciones"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useDeleteConversacion;
