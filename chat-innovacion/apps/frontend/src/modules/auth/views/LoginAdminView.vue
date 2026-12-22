<template>
  <div class="d-flex flex-column flex-md-row" style="min-height: 100vh">
    <!-- Panel oscuro: esta no es la entrada normal, y debe notarse -->
    <div
      class="flex-md-grow-1 d-flex align-center justify-center py-8 px-6 pa-md-10 panel-admin"
      :style="estiloPanelAdmin"
    >
      <div class="d-flex flex-column align-center ga-3 ga-md-4 text-center">
        <img
          v-if="aparienciaStore.logoPrincipalUrl"
          :src="aparienciaStore.logoPrincipalUrl"
          :alt="aparienciaStore.config.nombre_plataforma"
          class="logo-login"
        />
        <v-icon v-else size="72" color="white">mdi-shield-account-outline</v-icon>
        <p class="text-h6 text-md-h5 font-weight-bold text-white mb-0">
          {{ aparienciaStore.config.nombre_plataforma }} · Administración
        </p>
        <p class="text-body-2 text-md-body-1 text-white mb-0" style="opacity: 0.88; max-width: 340px">
          Entrada reservada. Si eres usuario de la plataforma, entra con tu correo.
        </p>
        <p
          v-if="aparienciaStore.config.nombre_institucion"
          class="text-caption text-white mb-0"
          style="opacity: 0.8"
        >
          {{ aparienciaStore.config.nombre_institucion }}
        </p>
      </div>
    </div>

    <div class="flex-grow-1 bg-surface d-flex align-center justify-center pa-6 pa-md-10">
      <div style="width: 100%; max-width: 380px">
        <div class="d-flex justify-center mb-6">
          <v-icon size="52" color="primary">mdi-shield-lock-outline</v-icon>
        </div>
        <h1 class="text-h4 font-weight-bold text-center mb-2">Administración</h1>
        <p class="text-body-2 text-onSurfaceVariant text-center mb-8">Entra con tu correo y contraseña</p>

        <v-form @submit.prevent="onSubmit">
          <v-text-field
            v-model="form.email"
            placeholder="Correo electrónico"
            aria-label="Correo electrónico"
            name="email"
            type="email"
            density="comfortable"
            autocomplete="email"
            append-inner-icon="mdi-email-outline"
            :error-messages="getErrorMessages(v$.email)"
            @blur="v$.email.$touch()"
            class="mb-2"
          />
          <v-text-field
            v-model="form.password"
            placeholder="Contraseña"
            aria-label="Contraseña"
            name="password"
            :type="verClave ? 'text' : 'password'"
            density="comfortable"
            autocomplete="current-password"
            :append-inner-icon="verClave ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
            :error-messages="getErrorMessages(v$.password)"
            @click:append-inner="verClave = !verClave"
            @blur="v$.password.$touch()"
          />
          <v-btn
            type="submit"
            color="primary"
            block
            size="large"
            rounded="lg"
            class="mt-4"
            :loading="loginMutation.isPending.value"
          >
            Entrar
          </v-btn>
        </v-form>

        <v-divider class="my-6" />

        <p class="text-body-2 text-onSurfaceVariant text-center mb-0">
          ¿Eres usuario de la plataforma?
          <router-link :to="{ name: 'login' }" class="text-primary font-weight-medium">
            Entra con tu correo
          </router-link>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from "vue";
import { useAuth } from "@/modules/auth/composables/useAuth";
import { useAparienciaStore } from "@/stores/apariencia";
import useVuelidate from "@vuelidate/core";
import { required, email as reglaEmail } from "@vuelidate/validators";
import { useValidationMessages } from "@/shared/composables/useValidationMessages";

defineOptions({ name: "LoginAdminView" });

const { loginMutation } = useAuth();
const aparienciaStore = useAparienciaStore();
const verClave = ref(false);

const estiloPanelAdmin = computed(() => {
  const url = aparienciaStore.loginImagenUrl;
  if (!url) return {};
  return {
    backgroundImage: `linear-gradient(145deg, rgba(5, 28, 71, 0.84) 0%, rgba(5, 28, 71, 0.72) 100%), url("${url}")`,
    backgroundSize: "cover",
    backgroundPosition: "center",
  };
});

const form = reactive({
  email: "",
  password: "",
});

const v$ = useVuelidate({ email: { required, reglaEmail }, password: { required } }, form);

const { getErrorMessages } = useValidationMessages({
  required: "Este campo es obligatorio",
  reglaEmail: "El correo no tiene un formato válido",
});

const onSubmit = async () => {
  if (!(await v$.value.$validate())) return;

  loginMutation.mutate({ ...form });
};
</script>

<style scoped>
/*
 * Fondo oscuro en lugar del azul institucional del login de usuario: son dos
 * puertas distintas y conviene que no se confundan de un vistazo. El backend
 * rechaza a un usuario normal aquí, pero mejor que ni lo intente.
 */
.panel-admin {
  /* gob-700 -> gob-900, los dos azules profundos de la escala de HubGOES */
  background: linear-gradient(145deg, #072f76 0%, #051c47 100%);
}

.logo-login {
  max-height: 96px;
  max-width: 240px;
  object-fit: contain;
}
</style>
