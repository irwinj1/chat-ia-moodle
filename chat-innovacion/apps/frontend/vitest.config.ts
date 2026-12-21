import { fileURLToPath } from "node:url";
import { mergeConfig, defineConfig, configDefaults } from "vitest/config";
import viteConfig from "./vite.config";

export default mergeConfig(
  viteConfig,
  defineConfig({
    test: {
      environment: "jsdom",
      exclude: [...configDefaults.exclude, "e2e/**"],
      root: fileURLToPath(new URL("./", import.meta.url)),
      globals: true,
      // Montar un componente de Vuetify importa sus .css, y Node no sabe
      // cargarlos: hay que procesarlos por Vite en vez de externalizarlos.
      server: {
        deps: {
          inline: ["vuetify"],
        },
      },
    },
  }),
);
