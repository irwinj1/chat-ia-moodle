import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { updateUser } from "@/modules/users/api/users";
import type { IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

interface UpdateUserParams {
  id: number;
  params: FormData;
}

const useUpdateUser = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ id, params }: UpdateUserParams) => updateUser(id, params),
    onSuccess: async (data: IApiMessagesResponseSuccess) => {
      apiMessagesResponsesSuccess(data.message);
      await queryClient.invalidateQueries({ queryKey: ["users"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useUpdateUser;
