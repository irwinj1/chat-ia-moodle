import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { addUser } from "@/modules/users/api/users";
import type { IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useAddUser = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (params: FormData) => addUser(params),
    onSuccess: async (data: IApiMessagesResponseSuccess) => {
      apiMessagesResponsesSuccess(data.message);
      await queryClient.invalidateQueries({ queryKey: ["users"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useAddUser;
