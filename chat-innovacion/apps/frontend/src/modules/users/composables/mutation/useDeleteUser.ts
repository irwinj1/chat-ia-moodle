import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { deleteUser } from "@/modules/users/api/users";
import type { IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useDeleteUser = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (id: number) => deleteUser(id),
    onSuccess: async (data: IApiMessagesResponseSuccess) => {
      apiMessagesResponsesSuccess(data.message);
      await queryClient.invalidateQueries({ queryKey: ["users"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useDeleteUser;
