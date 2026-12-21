import { useQuery } from "@tanstack/vue-query";
import { type Ref, computed } from "vue";
import { fetchModelosDeUsuario } from "@/modules/configuracion/api/configuracion";

/**
 * Modelos asignados a un usuario. Sin usuario seleccionado no se pide nada:
 * evita una petición a /api/usuarios/null/modelos.
 */
const useModelosDeUsuario = (usuarioId: Ref<number | null>) => {
  return useQuery({
    queryKey: computed(() => ["modelos-usuario", usuarioId.value]),
    queryFn: () => fetchModelosDeUsuario(usuarioId.value as number),
    enabled: computed(() => usuarioId.value !== null),
  });
};

export default useModelosDeUsuario;
