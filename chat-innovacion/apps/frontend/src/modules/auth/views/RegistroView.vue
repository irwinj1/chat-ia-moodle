<template>
  <div class="d-flex flex-column flex-md-row" style="min-height: 100vh">
    <div
      class="flex-md-grow-1 d-flex align-center justify-center py-8 px-6 pa-md-10 panel-marca"
      :style="estiloPanelMarca"
    >
      <div class="d-flex flex-column align-center ga-3 ga-md-4 text-center">
        <img
          v-if="aparienciaStore.logoPrincipalUrl"
          :src="aparienciaStore.logoPrincipalUrl"
          :alt="aparienciaStore.config.nombre_plataforma"
          class="logo-login"
        />
        <v-icon v-else size="72" color="white">mdi-message-text-outline</v-icon>
        <p class="text-h6 text-md-h5 font-weight-bold text-white mb-0">
          {{ aparienciaStore.config.login_panel_titulo || aparienciaStore.config.nombre_plataforma }}
        </p>
        <p class="text-body-2 text-md-body-1 text-white mb-0" style="opacity: 0.92; max-width: 360px">
          {{ aparienciaStore.config.login_panel_subtitulo }}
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
      <div style="width: 100%; max-width: 400px">
        <template v-if="solicitudEnviada">
          <div class="d-flex justify-center mb-5">
            <v-icon size="56" color="success">mdi-clock-check-outline</v-icon>
          </div>
          <h1 class="text-h4 font-weight-bold text-center mb-2">Solicitud recibida</h1>
          <p class="text-body-2 text-onSurfaceVariant text-center mb-6">
            Tu registro con <strong>{{ correoEnviado }}</strong> quedó pendiente de aprobación. Cuando un responsable
            asigne tus roles y active tu cuenta, recibirás un correo de confirmación para iniciar sesión.
          </p>
          <v-btn :to="{ name: 'login' }" color="primary" block size="large" rounded="lg">
            Ir a iniciar sesión
          </v-btn>
        </template>

        <template v-else>
          <div class="d-flex justify-center mb-6">
            <v-icon size="52" color="primary">mdi-account-plus-outline</v-icon>
          </div>
          <h1 class="text-h4 font-weight-bold text-center mb-2">{{ aparienciaStore.config.registro_form_titulo }}</h1>
          <p class="text-body-2 text-onSurfaceVariant text-center mb-6">
            {{ aparienciaStore.config.registro_form_subtitulo }}
          </p>

          <v-form @submit.prevent="onSubmit">
            <v-text-field
              v-model="form.nombre"
              placeholder="Nombre completo"
              aria-label="Nombre completo"
              name="nombre"
              density="comfortable"
              autocomplete="name"
              append-inner-icon="mdi-account-outline"
              :error-messages="getErrorMessages(v$.nombre)"
              @blur="v$.nombre.$touch()"
              class="mb-2"
            />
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
            />
            <v-btn
              type="submit"
              color="primary"
              block
              size="large"
              rounded="lg"
              class="mt-4"
              :loading="registroMutation.isPending.value"
            >
              Enviar solicitud
            </v-btn>
          </v-form>

          <p class="text-body-2 text-onSurfaceVariant text-center mt-6 mb-0">
            ¿Ya tienes una cuenta activa?
            <router-link :to="{ name: 'login' }" class="text-primary font-weight-medium">Entra aquí</router-link>
          </p>
        </template>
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

defineOptions({ name: "RegistroView" });

const { registroMutation } = useAuth();
const aparienciaStore = useAparienciaStore();

const estiloPanelMarca = computed(() => {
  const url = aparienciaStore.loginImagenUrl;
  if (!url) return {};
  return {
    backgroundImage: `linear-gradient(145deg, rgba(15, 21, 53, 0.72) 0%, rgba(15, 21, 53, 0.58) 100%), url("${url}")`,
    backgroundSize: "cover",
    backgroundPosition: "center",
  };
});

const form = reactive({
  nombre: "",
  email: "",
});

const solicitudEnviada = ref(false);
const correoEnviado = ref("");

const v$ = useVuelidate({ nombre: { required }, email: { required, reglaEmail } }, form);

const { getErrorMessages } = useValidationMessages({
  required: "Este campo es obligatorio",
  reglaEmail: "El correo no tiene un formato válido",
});

const onSubmit = async () => {
  if (!(await v$.value.$validate())) return;

  try {
    await registroMutation.mutateAsync({ ...form });
    correoEnviado.value = form.email;
    solicitudEnviada.value = true;
  } catch {}
};
</script>

<style scoped>
.panel-marca {
  background: linear-gradient(145deg, rgb(var(--v-theme-primarySoft)) 0%, rgb(var(--v-theme-primary)) 100%);
}

.logo-login {
  max-height: 96px;
  max-width: 240px;
  object-fit: contain;
}
</style>
