import { defineStore } from "pinia";
import {
  APARIENCIA_DEFAULT,
  fetchAparienciaSistema,
  resolverUrlImagen,
  type IAparienciaSistema,
} from "@/modules/configuracion/api/apariencia";

export const useAparienciaStore = defineStore("apariencia", {
  state: () => ({
    config: { ...APARIENCIA_DEFAULT } as IAparienciaSistema,
    cargada: false,
    cargando: false,
  }),
  getters: {
    logoPrincipalUrl: (state) => resolverUrlImagen(state.config.logo_principal_url),
    loginImagenUrl: (state) => resolverUrlImagen(state.config.login_imagen_url),
  },
  actions: {
    aplicar(datos: IAparienciaSistema) {
      this.config = { ...APARIENCIA_DEFAULT, ...datos };
      this.cargada = true;
      if (typeof document !== "undefined") {
        document.title = this.config.nombre_plataforma || APARIENCIA_DEFAULT.nombre_plataforma;
      }
    },
    async cargar(forzar = false) {
      if ((this.cargada || this.cargando) && !forzar) return;
      this.cargando = true;
      try {
        const res = await fetchAparienciaSistema();
        if (res?.data) {
          this.aplicar(res.data);
        }
      } catch {
        // Conserva los valores por defecto neutros si el backend no responde todavía.
      } finally {
        this.cargando = false;
      }
    },
  },
});
