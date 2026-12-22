<template>
  <!--
    Sin `<v-layout>` anidado: `App.vue` ya provee `<v-app>`, así `<v-app-bar>`
    y `<AppSidebar>` se posicionan con `position: fixed` de forma nativa y el
    header junto al menú permanecen siempre visibles al hacer scroll.
  -->
  <v-app-bar color="surfaceVariant" :elevation="0" class="barra-superior-fija">
    <!-- Sin barra lateral no hay nada que plegar -->
    <template v-if="hayMenu" v-slot:prepend>
      <v-app-bar-nav-icon color="primary" aria-label="Alternar menú de navegación" @click="alternarMenu" />
    </template>
    <v-app-bar-title class="titulo-barra">
      <div class="d-flex align-center ga-2 ga-sm-3 min-w-0">
        <img
          v-if="aparienciaStore.logoPrincipalUrl"
          :src="aparienciaStore.logoPrincipalUrl"
          :alt="aparienciaStore.config.nombre_plataforma"
          class="logo-barra flex-shrink-0"
        />
        <div class="d-flex flex-column min-w-0">
          <span class="text-primary font-weight-bold lh-titulo text-truncate">
            {{ aparienciaStore.config.nombre_plataforma }}
          </span>
          <span
            v-if="aparienciaStore.config.nombre_institucion"
            class="text-caption text-onSurfaceVariant lh-subtitulo text-truncate d-none d-sm-block"
          >
            {{ aparienciaStore.config.nombre_institucion }}
          </span>
        </div>
      </div>
    </v-app-bar-title>
    <template v-slot:append>
      <div class="d-flex align-center ga-1 ga-sm-3 pr-1 pr-sm-2">
        <div class="d-none d-md-flex align-center ga-2 user-info">
          <v-avatar size="32" color="primarySoft">
            <v-icon size="18" color="white">mdi-account</v-icon>
          </v-avatar>
          <div class="d-flex flex-column">
            <span class="text-body-2 font-weight-medium text-onSurface">{{ authStore.userInfo?.nombre_completo }}</span>
            <span class="text-caption text-onSurfaceVariant">{{ authStore.userInfo?.email }}</span>
          </div>
        </div>
        <v-btn
          variant="tonal"
          color="primary"
          size="small"
          class="d-none d-sm-inline-flex"
          prepend-icon="mdi-key-chain-variant"
          @click="dialogoCredenciales = true"
        >
          Mis credenciales
        </v-btn>
        <v-btn
          icon
          variant="tonal"
          color="primary"
          size="small"
          class="d-inline-flex d-sm-none"
          title="Mis credenciales"
          aria-label="Mis credenciales"
          @click="dialogoCredenciales = true"
        >
          <v-icon size="18">mdi-key-chain-variant</v-icon>
        </v-btn>

        <v-btn
          icon
          variant="text"
          color="onSurface"
          :title="temaStore.esOscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
          :aria-label="temaStore.esOscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
          @click="temaStore.alternar"
        >
          <v-icon>{{ temaStore.esOscuro ? "mdi-weather-sunny" : "mdi-weather-night" }}</v-icon>
        </v-btn>

        <!-- Era `md:chip_extraction`, que no es un icono de salida -->
        <v-btn icon variant="text" color="onSurface" title="Cerrar sesión" aria-label="Cerrar sesión" @click="logout">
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
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import { useRoute } from "vue-router";
import { useDisplay } from "vuetify";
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
const { smAndDown } = useDisplay();
const { logout } = useAuth();
const dialogoCredenciales = ref(false);

/** Lo declara la ruta con `meta.pantallaCompleta` */
const pantallaCompleta = computed(() => route.meta.pantallaCompleta === true);

/** Con una sola ruta, AppSidebar no se muestra */
const hayMenu = computed(() => authStore.menuRoutes.length > 1);

const alternarMenu = () => {
  if (smAndDown.value) {
    appStore.toggleMobileDrawer();
  } else {
    appStore.toggleRail();
  }
};
</script>

<style scoped>
.barra-superior-fija {
  border-bottom: 1px solid rgb(var(--v-theme-outlineVariant));
}

.main-dashboard {
  background-color: rgb(var(--v-theme-surfaceVariant));
  min-height: 100vh;
}

/*
 * `height: 100%` del hijo solo mide algo si el padre tiene altura. v-main ya
 * reserva el hueco de la app-bar con padding-top, así que aquí se fija el
 * alto de la ventana y se descuenta ese padding: sin esto el chat se
 * desbordaba por abajo en vez de ajustarse.
 */
.main-dashboard--completa {
  height: 100vh;
  height: 100dvh;
  box-sizing: border-box;
}

.titulo-barra {
  min-width: 0;
}

.min-w-0 {
  min-width: 0;
}

.logo-barra {
  max-height: 32px;
  max-width: 130px;
  object-fit: contain;
}

.lh-titulo {
  font-size: clamp(0.9rem, 0.82rem + 0.35vw, 1.05rem);
  line-height: 1.15;
}

.lh-subtitulo {
  line-height: 1.1;
}
</style>
