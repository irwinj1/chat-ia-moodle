import { useQuery } from "@tanstack/vue-query";
import { fetchCatalogoModelos } from "@/modules/configuracion/api/configuracion";

/** Catálogo completo con los inactivos. Solo lo puede pedir un ADMIN. */
const useCatalogoModelos = () => {
  return useQuery({
    queryKey: ["catalogo-modelos"],
    queryFn: fetchCatalogoModelos,
  });
};

export default useCatalogoModelos;
