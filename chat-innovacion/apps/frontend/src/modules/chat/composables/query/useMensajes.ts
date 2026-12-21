import { useQuery } from "@tanstack/vue-query";
import { type Ref, computed } from "vue";
import { fetchMensajes } from "@/modules/chat/api/chat";

/**
 * Mensajes de una conversación. Se desactiva mientras no haya conversación
 * seleccionada (`id` nulo), para no pedir /api/conversaciones/null/mensajes.
 */
const useMensajes = (conversacionId: Ref<number | null>) => {
  return useQuery({
    queryKey: computed(() => ["mensajes", conversacionId.value]),
    queryFn: () => fetchMensajes(conversacionId.value as number, 1, 100),
    enabled: computed(() => conversacionId.value !== null),
    staleTime: 5000,
  });
};

export default useMensajes;
