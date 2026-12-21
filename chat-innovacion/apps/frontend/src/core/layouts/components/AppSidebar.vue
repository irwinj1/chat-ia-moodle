<!-- eslint-disable vuejs-accessibility/click-events-have-key-events -->
<template>
  <!--
    Con una sola entrada de menú esta columna no aporta nada y le quita
    ~245 px al contenido: un usuario normal solo tiene Chat, y la barra se
    quedaba casi vacía al lado del panel oscuro de conversaciones.
  -->
  <v-navigation-drawer
    v-if="menuRoutes.length > 1"
    v-model="drawer"
    :rail="railHandler"
    permanent
    class="custom-rail-drawer"
    :class="{ 'has-scroll': hasScroll }"
    color="surfaceVariant"
    :elevation="0"
  >
    <div v-if="!railHandler" class="d-flex justify-center py-4 px-3">
      <img
        v-if="aparienciaStore.logoPrincipalUrl"
        :src="aparienciaStore.logoPrincipalUrl"
        :alt="aparienciaStore.config.nombre_plataforma"
        class="logo-sidebar"
      />
      <v-icon v-else size="52" color="primary">mdi-message-text-outline</v-icon>
    </div>
    <v-list density="compact" nav class="primary" v-model:opened="openedGroups">
      <template v-for="(item, index) in menuRoutes" :key="index">
        <v-list-group v-if="item.rutas_hijas && item.rutas_hijas.length" :value="item.nombre">
          <template v-slot:activator="{ props }">
            <v-list-item
              v-bind="props"
              :prepend-icon="item.icono"
              :title="item.nombre"
              :class="{ 'active-list-item': isGroupActive(item.rutas_hijas) }"
            ></v-list-item>
          </template>
          <v-list-item
            active-class="active-list-item"
            v-for="child in item.rutas_hijas"
            :key="child.nombre_uri || child.uri"
            :title="child.nombre"
            :prepend-icon="child.icono"
            :active="route.path === child.uri"
            @click="navigateTo(child.uri)"
          ></v-list-item>
        </v-list-group>

        <v-list-item
          v-else
          active-class="active-list-item"
          :prepend-icon="item.icono"
          :title="item.nombre"
          :active="route.path === item.uri"
          @click="navigateTo(item.uri)"
        ></v-list-item>
      </template>
    </v-list>
  </v-navigation-drawer>
</template>

<script setup lang="ts">
import { computed, ref, watch, onMounted, onUnmounted, nextTick } from "vue";
import { useRoute, useRouter } from "vue-router";
import { storeToRefs } from "pinia";
import { useAppStore } from "@/stores/app";
import { useAuthStore } from "@/stores/auth";
import { useAparienciaStore } from "@/stores/apariencia";

const appStore = useAppStore();
const drawer = ref(true);
const authStore = useAuthStore();
const aparienciaStore = useAparienciaStore();
const { menuRoutes } = storeToRefs(authStore);

const route = useRoute();
const router = useRouter();
const openedGroups = ref<string[]>([]);
const railHandler = computed(() => appStore.rail);
const hasScroll = ref(false);

const isMobile = computed(() => window.innerWidth <= 430);

// Función centralizada para navegar y asegurar el cierre del menú
const navigateTo = (uri: string) => {
  router.push(uri);

  if (!railHandler.value && isMobile.value) {
    appStore.toggleRail();
  }
  openedGroups.value = [];
};

const isGroupActive = (hijas: { uri: string }[]) => hijas.some((hija) => hija.uri === route.path);

const checkScroll = () => {
  nextTick(() => {
    const drawerContent = document.querySelector(".custom-rail-drawer .v-navigation-drawer__content");
    if (drawerContent) {
      hasScroll.value = drawerContent.scrollHeight > drawerContent.clientHeight;
    }
  });
};

let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
  checkScroll();

  const drawerContent = document.querySelector(".custom-rail-drawer .v-navigation-drawer__content");
  if (drawerContent) {
    resizeObserver = new ResizeObserver(() => {
      checkScroll();
    });
    resizeObserver.observe(drawerContent);
  }

  window.addEventListener("resize", checkScroll);
});

onUnmounted(() => {
  if (resizeObserver) {
    resizeObserver.disconnect();
  }
  window.removeEventListener("resize", checkScroll);
});

// Watcher para limpiar los grupos cuando el sidebar pase a modo cerrado por cualquier otro motivo externo
watch(railHandler, (isRail) => {
  if (isRail && openedGroups.value.length > 0) {
    openedGroups.value = [];
  }
  checkScroll();
});

// Abre el sidebar al tocar un grupo (Solo en escritorio)
watch(openedGroups, (newOpenedGroups) => {
  if (railHandler.value && newOpenedGroups.length > 0) {
    if (!isMobile.value) {
      appStore.toggleRail();
    } else {
      openedGroups.value = [];
    }
  }
});

watch(
  menuRoutes,
  () => {
    checkScroll();
  },
  { deep: true },
);
</script>

<style scoped>
.logo-sidebar {
  max-height: 52px;
  max-width: 170px;
  object-fit: contain;
}

.active-list-item {
  background-color: rgba(var(--v-theme-primary), 0.01) !important;
  border-left: 4px solid rgb(var(--v-theme-primary)) !important;
  color: rgb(var(--v-theme-primary)) !important;
}

:deep(.v-list-item-title) {
  text-overflow: unset;
  white-space: normal;
}

@media screen and (max-width: 430px) {
  .custom-rail-drawer.v-navigation-drawer--left.v-navigation-drawer {
    position: fixed !important;
    transform: translateX(0) !important;
    width: 100% !important;
    z-index: 100;
  }
  .custom-rail-drawer.v-navigation-drawer--left.v-navigation-drawer.v-navigation-drawer--rail {
    transform: translateX(-100%) !important;
  }
}

:deep(.v-list-item__prepend > .v-badge .v-icon),
:deep(.v-list-item__prepend > .v-icon),
:deep(.v-list-item__append > .v-badge .v-icon),
:deep(.v-list-item__append > .v-icon) {
  opacity: 1 !important;
}

.custom-rail-drawer.v-navigation-drawer--rail {
  width: 64px !important;
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-list-item-title) {
  text-overflow: ellipsis !important;
  white-space: nowrap !important;
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-navigation-drawer__content) {
  scrollbar-width: thin;
  scrollbar-color: rgba(0, 0, 0, 0.2) transparent;
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-navigation-drawer__content)::-webkit-scrollbar {
  width: 6px;
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-navigation-drawer__content)::-webkit-scrollbar-track {
  background: transparent;
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-navigation-drawer__content)::-webkit-scrollbar-thumb {
  background-color: rgba(0, 0, 0, 0.2);
  border-radius: 3px;
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-navigation-drawer__content)::-webkit-scrollbar-thumb:hover {
  background-color: rgba(0, 0, 0, 0.3);
}

.custom-rail-drawer.v-navigation-drawer--rail :deep(.v-list-item__prepend) {
  width: 60px !important;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 !important;
}

.custom-rail-drawer.v-navigation-drawer--rail.has-scroll :deep(.v-list-item__prepend) {
  width: auto !important;
}

@media (pointer: coarse) {
  .custom-rail-drawer.v-navigation-drawer--rail :deep(.v-list-item__prepend) {
    width: auto !important;
  }

  .custom-rail-drawer.v-navigation-drawer--rail.has-scroll :deep(.v-navigation-drawer__content) {
    padding-right: 6px;
  }
}
</style>
