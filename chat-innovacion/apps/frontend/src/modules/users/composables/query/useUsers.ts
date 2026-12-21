import { useQuery } from "@tanstack/vue-query";
import { type Ref, computed } from "vue";
import { fetchUsers } from "@/modules/users/api/users";
import type { EstadoRegistro } from "@/modules/users/types/IUser";
import type { QueryParamsWithSearch } from "@/shared/types/QueryParams";

export interface UsersQueryParams extends QueryParamsWithSearch {
  estado_registro?: EstadoRegistro | "";
}

const useUsers = (params: Ref<UsersQueryParams>) => {
  return useQuery({
    queryKey: computed(() => ["users", params.value]),
    queryFn: () =>
      fetchUsers(
        params.value.page,
        params.value.per_page,
        params.value.search ?? "",
        params.value.estado_registro ?? "",
      ),
    placeholderData: (prev) => prev,
    staleTime: 5000,
  });
};

export default useUsers;
