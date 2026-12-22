<template>
  <div class="d-flex flex-column justify-center align-center fill-height pa-6 text-center">
    <lottie-animation
      ref="anim"
      :animation-data="NotFoundAnimation"
      :loop="true"
      :auto-play="true"
      :speed="1"
    ></lottie-animation>
    <div class="my-4" style="max-width: 420px; width: 100%">
      <p class="text-h4 font-weight-bold text-primary">Página no encontrada (404)</p>
      <v-btn color="primary" block rounded variant="outlined" class="my-6" @click="logout()">
        Volver al inicio de sesión
      </v-btn>
    </div>
  </div>
</template>
<script lang="ts" setup>
import { onMounted, ref } from "vue";
import { LottieAnimation } from "lottie-web-vue";
import NotFoundAnimation from "@/shared/assets/lottie/404.json";
import { useAuth } from "@/modules/auth/composables/useAuth";

const { logout } = useAuth();

const anim = ref();

onMounted(() => {
  setTimeout(() => {
    anim.value?.play();
  }, 500);
});
</script>
