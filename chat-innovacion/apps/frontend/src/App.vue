<template>
  <v-app>
    <AppLayout />
  </v-app>
  <VueQueryDevtools />
</template>

<script setup lang="ts">
import { watch, onMounted } from "vue";
import { useTheme } from "vuetify";
import { VueQueryDevtools } from "@tanstack/vue-query-devtools";
import { useTemaStore } from "@/stores/tema";
import { useAparienciaStore } from "@/stores/apariencia";

/*
 * El tema se aplica aquí y no en `main.ts` porque `useTheme()` necesita estar
 * dentro del árbol de la aplicación, con Vuetify y Pinia ya instalados.
 */
const tema = useTheme();
const temaStore = useTemaStore();
const aparienciaStore = useAparienciaStore();

watch(
  () => temaStore.nombreVuetify,
  (nombre) => {
    tema.change(nombre);
  },
  { immediate: true },
);

onMounted(() => {
  temaStore.escucharSistema();
  void aparienciaStore.cargar();
});
</script>
