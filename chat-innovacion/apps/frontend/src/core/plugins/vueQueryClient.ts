import { VueQueryPlugin, type VueQueryPluginOptions, QueryClient, type QueryClientConfig } from "@tanstack/vue-query";

// Configuración del cliente de consulta
const queryClientConfig: QueryClientConfig = {
  defaultOptions: {
    queries: {
      refetchOnWindowFocus: false,
      staleTime: 1000 * 60 * 60,
      retry: false,
    },
  },
};

// Crear una instancia de QueryClient
const queryClient = new QueryClient(queryClientConfig);

// Configuración del plugin de Vue Query
const vueQueryPluginOptions: VueQueryPluginOptions = {
  queryClient,
};

export { VueQueryPlugin, vueQueryPluginOptions };
