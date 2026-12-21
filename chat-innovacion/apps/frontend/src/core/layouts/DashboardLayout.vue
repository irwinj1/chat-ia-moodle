<template>
  <v-layout>
    <v-app-bar color="surfaceVariant" :elevation="0">
      <!-- Sin barra lateral no hay nada que plegar -->
      <template v-if="hayMenu" v-slot:prepend>
        <v-app-bar-nav-icon color="primary" @click="appStore.toggleRail" />
      </template>
      <v-app-bar-title>
        <div class="d-flex align-center ga-3">
          <img
            v-if="aparienciaStore.logoPrincipalUrl"
            :src="aparienciaStore.logoPrincipalUrl"
            :alt="aparienciaStore.config.nombre_plataforma"
            class="logo-barra"
          />
          <div class="d-flex flex-column">
            <span class="text-primary font-weight-bold lh-titulo">{{ aparienciaStore.config.nombre_plataforma }}</span>
            <span
              v-if="aparienciaStore.config.nombre_institucion"
              class="text-caption text-onSurfaceVariant lh-subtitulo"
            >
              {{ aparienciaStore.config.nombre_institucion }}
            </span>
          </div>
        </div>
      </v-app-bar-title>
      <template v-slot:append>
        <div class="d-flex align-center items-center ga-4">
          <div class="d-flex ga-2 user-info">
            <v-avatar size="32" color="primarySoft">
              <v-icon size="18" color="white">mdi-account</v-icon>
            </v-avatar>
            <div class="d-flex flex-column">
              <span class="text-title-medium text-onSurface">{{ authStore.userInfo?.nombre_completo }}</span>
              <span class="text-body-small text-onSurfaceVariant">{{ authStore.userInfo?.email }}</span>
            </div>
          </div>
          <v-btn
            variant="tonal"
            color="primary"
            size="small"
            prepend-icon="mdi-key-chain-variant"
            @click="dialogoCredenciales = true"
          >
            Mis credenciales
          </v-btn>

          <v-btn
            icon
            variant="text"
            :title="temaStore.esOscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
            :aria-label="temaStore.esOscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
            @click="temaStore.alternar"
          >
            <v-icon>{{ temaStore.esOscuro ? "mdi-weather-sunny" : "mdi-weather-night" }}</v-icon>
          </v-btn>

          <!-- Era `md:chip_extraction`, que no es un icono de salida -->
          <v-btn icon variant="text" title="Cerrar sesión" aria-label="Cerrar sesión" @click="logout">
            <v-icon>mdi-logout</v-icon>
          </v-btn>
        </div>
      </template>
    </v-app-bar>

    <AppSidebar />

    <!--
      `pantallaCompleta` quita el contenedor con padding: el chat ocupa todo
      el alto y su barra oscura debe pegarse a los bordes. Con el contenedor
      quedaba un canalón blanco a la izquierda y una franja al pie, porque el
      padding del container se sumaba a la altura ya calculada de la vista.
      Las demás pantallas traen su propio padding, así que no las afecta.
    -->
    <v-main class="main-dashboard" :class="{ 'main-dashboard--completa': pantallaCompleta }">
      <component
        :is="pantallaCompleta ? 'div' : 'v-container'"
        :fluid="pantallaCompleta ? undefined : true"
        :class="{ 'h-100': pantallaCompleta }"
      >
        <slot></slot>
      </component>
    </v-main>

    <MisCredencialesDialog v-model:show="dialogoCredenciales" />
  </v-layout>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import { useRoute } from "vue-router";
import AppSidebar from "@/core/layouts/components/AppSidebar.vue";
import MisCredencialesDialog from "@/modules/users/components/MisCredencialesDialog.vue";
import { useAppStore } from "@/stores/app";
import { useAuth } from "@/modules/auth/composables/useAuth";
import { useAuthStore } from "@/stores/auth";
import { useTemaStore } from "@/stores/tema";
import { useAparienciaStore } from "@/stores/apariencia";

defineOptions({ name: "DashboardLayout" });

const appStore = useAppStore();
const authStore = useAuthStore();
const temaStore = useTemaStore();
const aparienciaStore = useAparienciaStore();
const route = useRoute();
const { logout } = useAuth();
const dialogoCredenciales = ref(false);

/** Lo declara la ruta con `meta.pantallaCompleta` */
const pantallaCompleta = computed(() => route.meta.pantallaCompleta === true);

/** Con una sola ruta, AppSidebar no se muestra */
const hayMenu = computed(() => authStore.menuRoutes.length > 1);
</script>

<style scoped>
.main-dashboard {
  background-color: rgb(var(--v-theme-surfaceVariant));
}

/*
 * `height: 100%` del hijo solo mide algo si el padre tiene altura. v-main ya
 * reserva el hueco de la app-bar con padding-top, así que aquí se fija el
 * alto de la ventana y se descuenta ese padding: sin esto el chat se
 * desbordaba por abajo en vez de ajustarse.
 */
.main-dashboard--completa {
  height: 100vh;
  box-sizing: border-box;
}

.logo-barra {
  max-height: 34px;
  max-width: 140px;
  object-fit: contain;
}

.lh-titulo {
  line-height: 1.15;
}

.lh-subtitulo {
  line-height: 1.1;
}
</style>
