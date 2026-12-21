import { useQuery } from "@tanstack/vue-query";
import { type Ref, computed } from "vue";
import { fetchConversaciones } from "@/modules/chat/api/chat";
import type { QueryParamsWithSearch } from "@/shared/types/QueryParams";

const useConversaciones = (params: Ref<QueryParamsWithSearch>) => {
  return useQuery({
    queryKey: computed(() => ["conversaciones", params.value]),
    queryFn: () => fetchConversaciones(params.value.page, params.value.per_page),
    placeholderData: (prev) => prev,
    staleTime: 5000,
  });
};

export default useConversaciones;
