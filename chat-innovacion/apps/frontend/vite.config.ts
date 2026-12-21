import { fileURLToPath, URL } from "node:url";
import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import vuetify from "vite-plugin-vuetify";

export default defineConfig({
  plugins: [vue(), vuetify({ autoImport: true })],
  resolve: {
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
  },
  optimizeDeps: {
    /*
     * `vuetify` a secas no basta: `vite-plugin-vuetify` con `autoImport`
     * importa cada componente por su propio subcamino
     * (`vuetify/components/VDataTable`, ...), y Vite solo los descubre
     * cuando una pantalla los usa por primera vez. Al descubrirlos
     * reoptimiza y **recarga la página entera**, que es el parpadeo en
     * blanco al cambiar de sección.
     *
     * El patrón los declara todos por adelantado, así la optimización
     * ocurre una vez al arrancar y navegar ya no recarga nada.
     */
    include: ["vuetify", "vuetify/components/*", "vuetify/directives/*", "vuetify/labs/*"],
  },
  server: {
    // En Docker (Windows/macOS) los eventos del sistema de archivos no llegan al contenedor
    watch: { usePolling: process.env.WATCH_POLLING === "true" },
  },
});
