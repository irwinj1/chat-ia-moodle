<template>
  <component :is="layout">
    <v-snackbar
      v-model="alert.show"
      :timeout="5000"
      position="fixed"
      attach="body"
      z-index="7000"
      :color="alert.type"
      location="top right"
      contained
    >
      <template v-slot:prepend>
        <v-avatar class="bell-shake" color="white" variant="outlined">
          <v-icon
            :icon="alert.type === 'success' ? 'mdi-check-circle-outline' : 'mdi-alert-circle-outline'"
            color="white"
          />
        </v-avatar>
      </template>
      <span class="text-white ma-4">{{ alert.message }}</span>
      <template v-slot:actions>
        <v-btn color="white" size="small" icon="mdi-close" @click="alert.show = false" />
      </template>
    </v-snackbar>
    <router-view />
  </component>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useRoute } from "vue-router";
import { useAppStore } from "@/stores/app";

defineOptions({ name: "AppLayout" });

const appStore = useAppStore();
const route = useRoute();

const alert = computed(() => appStore.alert);
const layout = computed(() => {
  const layoutName = route.meta.layout;
  return layoutName ? `${layoutName}Layout` : "div";
});
</script>

<style scoped>
.bell-shake :deep(.v-icon) {
  animation: bell-shake 1.8s ease 0s infinite;
}

@keyframes bell-shake {
  0%,
  100% {
    transform: rotate(0deg);
  }
  5% {
    transform: rotate(16deg);
  }
  10% {
    transform: rotate(-16deg);
  }
  15% {
    transform: rotate(12deg);
  }
  20% {
    transform: rotate(-8deg);
  }
  25% {
    transform: rotate(6deg);
  }
  30% {
    transform: rotate(0deg);
  }
}
</style>
