<template>
  <div class="d-flex flex-column flex-md-row" style="min-height: 100vh">
    <!-- Panel de marca personalizable -->
    <div
      class="flex-md-grow-1 d-flex align-center justify-center py-8 px-6 pa-md-10 panel-marca"
      :style="estiloPanelMarca"
    >
      <div class="d-flex flex-column align-center ga-3 ga-md-4 text-center panel-marca__contenido">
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
      <div style="width: 100%; max-width: 380px">
        <!-- ── Paso 1: el correo ── -->
        <template v-if="paso === 'correo'">
          <div class="d-flex justify-center mb-6">
            <v-icon size="52" color="primary">mdi-email-fast-outline</v-icon>
          </div>
          <h1 class="text-h4 font-weight-bold text-center mb-2">{{ aparienciaStore.config.login_form_titulo }}</h1>
          <p class="text-body-2 text-onSurfaceVariant text-center mb-8">
            {{ aparienciaStore.config.login_form_subtitulo }}
          </p>

          <v-form @submit.prevent="pedirCodigo">
            <v-text-field
              v-model="formCorreo.email"
              placeholder="Correo electrónico"
              aria-label="Correo electrónico"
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
              :loading="solicitarCodigoMutation.isPending.value"
            >
              {{ aparienciaStore.config.login_boton_texto }}
            </v-btn>
          </v-form>
        </template>

        <!-- ── Paso 2: el código ── -->
        <template v-else>
          <div class="d-flex justify-center mb-6">
            <v-icon size="52" color="primary">mdi-shield-check-outline</v-icon>
          </div>
          <h1 class="text-h4 font-weight-bold text-center mb-2">Revisa tu correo</h1>
          <p class="text-body-2 text-onSurfaceVariant text-center mb-8">
            Enviamos un código a <strong class="text-onSurface">{{ formCorreo.email }}</strong> si esa cuenta existe.
          </p>

          <v-form @submit.prevent="entrar">
            <v-text-field
              ref="campoCodigo"
              :model-value="formCodigo.codigo"
              placeholder="Código"
              aria-label="Código"
              density="comfortable"
              autocomplete="one-time-code"
              class="campo-codigo"
              :maxlength="longitudCodigo"
              :error-messages="getErrorMessages(vCodigo.codigo)"
              @update:model-value="alEscribirCodigo"
              @blur="vCodigo.codigo.$touch()"
            />
            <v-btn
              type="submit"
              color="primary"
              block
              size="large"
              rounded="lg"
              class="mt-2"
              :loading="verificarCodigoMutation.isPending.value"
            >
              Entrar
            </v-btn>
          </v-form>

          <div class="d-flex align-center justify-space-between mt-6">
            <v-btn variant="text" color="primary" size="small" @click="volver">
              <v-icon start size="16">mdi-arrow-left</v-icon>
              Otro correo
            </v-btn>
            <v-btn
              variant="text"
              color="primary"
              size="small"
              :disabled="segundosParaReenviar > 0"
              :loading="solicitarCodigoMutation.isPending.value"
              @click="pedirCodigo"
            >
              {{ segundosParaReenviar > 0 ? `Reenviar en ${segundosParaReenviar}s` : "Reenviar código" }}
            </v-btn>
          </div>
        </template>

        <p class="text-body-2 text-onSurfaceVariant text-center mt-8 mb-2">
          ¿No tienes cuenta?
          <router-link :to="{ name: 'registro' }" class="text-primary font-weight-medium">Regístrate</router-link>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onUnmounted, reactive, ref } from "vue";
import { useRoute } from "vue-router";
import { useAuth } from "@/modules/auth/composables/useAuth";
import { useAparienciaStore } from "@/stores/apariencia";
import useVuelidate from "@vuelidate/core";
import { required, email as reglaEmail, minLength } from "@vuelidate/validators";
import { useValidationMessages } from "@/shared/composables/useValidationMessages";

defineOptions({ name: "LoginView" });

const { solicitarCodigoMutation, verificarCodigoMutation } = useAuth();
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

const longitudCodigo = 6;
const esperaReenvio = 60;

const ruta = useRoute();

/**
 * Al venir del registro el correo llega en la URL: repetirlo a mano justo
 * después de escribirlo sería absurdo.
 */
const paso = ref<"correo" | "codigo">("correo");
const formCorreo = reactive({ email: typeof ruta.query.email === "string" ? ruta.query.email : "" });
const formCodigo = reactive({ codigo: "" });
const segundosParaReenviar = ref(0);

/**
 * El campo se enfoca al llegar al paso 2, no con `autofocus`: ese atributo
 * mueve el foco nada más cargar la página, antes de que un lector de
 * pantalla haya anunciado de qué va la pantalla.
 */
const campoCodigo = ref<{ focus: () => void } | null>(null);

let temporizador: ReturnType<typeof setInterval> | null = null;

const v$ = useVuelidate({ email: { required, reglaEmail } }, formCorreo);
const vCodigo = useVuelidate({ codigo: { required, minLength: minLength(longitudCodigo) } }, formCodigo);

const { getErrorMessages } = useValidationMessages({
  required: "Este campo es obligatorio",
  reglaEmail: "El correo no tiene un formato válido",
  minLength: `El código tiene ${longitudCodigo} caracteres`,
});

const detenerCuenta = () => {
  if (temporizador !== null) clearInterval(temporizador);
  temporizador = null;
};

/** El backend rechaza pedir otro código demasiado pronto; se refleja aquí */
const empezarCuenta = () => {
  segundosParaReenviar.value = esperaReenvio;
  detenerCuenta();

  temporizador = setInterval(() => {
    segundosParaReenviar.value -= 1;
    if (segundosParaReenviar.value <= 0) detenerCuenta();
  }, 1000);
};

onUnmounted(detenerCuenta);

const pedirCodigo = async () => {
  if (!(await v$.value.$validate())) return;

  await solicitarCodigoMutation.mutateAsync(formCorreo.email);

  paso.value = "codigo";
  empezarCuenta();

  await nextTick();
  campoCodigo.value?.focus();
};

/** El código se guarda siempre en mayúscula, como lo genera el backend */
const alEscribirCodigo = (valor: string) => {
  formCodigo.codigo = valor.toUpperCase().replace(/\s/g, "");
};

const entrar = async () => {
  if (!(await vCodigo.value.$validate())) return;

  verificarCodigoMutation.mutate({ email: formCorreo.email, codigo: formCodigo.codigo });
};

const volver = () => {
  paso.value = "correo";
  formCodigo.codigo = "";
  vCodigo.value.$reset();
  detenerCuenta();
  segundosParaReenviar.value = 0;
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

/* El código se lee carácter a carácter: monoespaciado y separado */
.campo-codigo :deep(input) {
  font-family: ui-monospace, "SFMono-Regular", Menlo, monospace;
  font-size: 1.5rem;
  letter-spacing: 0.5rem;
  text-align: center;
  text-transform: uppercase;
}
</style>
