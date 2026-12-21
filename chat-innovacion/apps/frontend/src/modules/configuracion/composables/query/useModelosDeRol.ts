import { useQuery } from "@tanstack/vue-query";
import { type Ref, computed } from "vue";
import { fetchModelosDeRol } from "@/modules/configuracion/api/configuracion";

/** Modelos que recibe todo usuario del rol indicado */
const useModelosDeRol = (rol: Ref<string>) => {
  return useQuery({
    queryKey: computed(() => ["modelos-rol", rol.value]),
    queryFn: () => fetchModelosDeRol(rol.value),
  });
};

export default useModelosDeRol;
