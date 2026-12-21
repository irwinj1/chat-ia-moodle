import { useQuery } from "@tanstack/vue-query";
import { fetchAgentes } from "@/modules/chat/api/chat";

const useAgentes = () => {
  return useQuery({
    queryKey: ["agentes"],
    queryFn: fetchAgentes,
  });
};

export default useAgentes;
