import { useQuery } from "@tanstack/vue-query";
import { fetchModelos } from "@/modules/chat/api/chat";

/** Modelos permitidos para el usuario autenticado. Cambian poco: sin staleTime corto. */
const useModelos = () => {
  return useQuery({
    queryKey: ["modelos"],
    queryFn: fetchModelos,
  });
};

export default useModelos;
