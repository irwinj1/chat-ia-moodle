<template>
  <v-card variant="outlined" class="borde">
    <v-card-text>
      <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-5">
        <div>
          <h2 class="text-subtitle-1 font-weight-bold text-onSurface mb-1">
            Identidad visual, institución y pantalla de acceso
          </h2>
          <p class="text-body-2 text-onSurfaceVariant mb-0">
            Personaliza el logo principal del sistema, el nombre de la institución, la imagen de fondo y todos los
            textos del inicio de sesión y registro.
          </p>
        </div>
        <v-btn
          color="primary"
          prepend-icon="mdi-content-save-outline"
          :loading="guardarMutation.isPending.value"
          @click="guardar"
        >
          Guardar cambios
        </v-btn>
      </div>

      <v-row>
        <!-- Columna izquierda: formulario de textos e imágenes -->
        <v-col cols="12" lg="7">
          <p class="text-caption font-weight-bold text-uppercase text-onSurfaceVariant mb-3">
            Identidad general del sistema
          </p>
          <v-row class="mb-2">
            <v-col cols="12" md="6">
              <AppInputWrapper id="apariencia-plataforma" label="Nombre de la plataforma">
                <template #content>
                  <v-text-field
                    v-model="form.nombre_plataforma"
                    placeholder="Ej. Asistente IA Institucional"
                    aria-label="Nombre de la plataforma"
                    density="comfortable"
                    counter="120"
                    maxlength="120"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
            <v-col cols="12" md="6">
              <AppInputWrapper id="apariencia-institucion" label="Nombre de la institución">
                <template #content>
                  <v-text-field
                    v-model="form.nombre_institucion"
                    placeholder="Ej. Universidad / Institución"
                    aria-label="Nombre de la institución"
                    density="comfortable"
                    counter="180"
                    maxlength="180"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
          </v-row>

          <p class="text-caption font-weight-bold text-uppercase text-onSurfaceVariant mb-3">
            Imágenes (logo principal y portada del login)
          </p>
          <v-row class="mb-4">
            <v-col cols="12" md="6">
              <div class="pa-3 border rounded-lg">
                <div class="d-flex align-center justify-space-between mb-2">
                  <span class="text-body-2 font-weight-medium">Logo principal</span>
                  <v-btn
                    v-if="previewLogoUrl"
                    size="x-small"
                    color="error"
                    variant="text"
                    @click="quitarLogo"
                  >
                    Quitar
                  </v-btn>
                </div>
                <div class="caja-preview mb-3 d-flex align-center justify-center rounded-lg">
                  <img
                    v-if="previewLogoUrl"
                    :src="previewLogoUrl"
                    alt="Vista previa del logo principal"
                    class="img-preview-logo"
                  />
                  <v-icon v-else size="40" color="onSurfaceVariant">mdi-image-outline</v-icon>
                </div>
                <v-file-input
                  v-model="archivoLogo"
                  label="Subir logo (PNG, JPG, WEBP)"
                  single-line
                  v-bind="{ accept: 'image/png,image/jpeg,image/webp,image/gif' }"
                  density="compact"
                  prepend-icon=""
                  prepend-inner-icon="mdi-upload"
                  hide-details
                  clearable
                />
              </div>
            </v-col>

            <v-col cols="12" md="6">
              <div class="pa-3 border rounded-lg">
                <div class="d-flex align-center justify-space-between mb-2">
                  <span class="text-body-2 font-weight-medium">Imagen del panel de login</span>
                  <v-btn
                    v-if="previewLoginUrl"
                    size="x-small"
                    color="error"
                    variant="text"
                    @click="quitarImagenLogin"
                  >
                    Quitar
                  </v-btn>
                </div>
                <div class="caja-preview mb-3 d-flex align-center justify-center rounded-lg overflow-hidden">
                  <img
                    v-if="previewLoginUrl"
                    :src="previewLoginUrl"
                    alt="Vista previa de imagen de login"
                    class="img-preview-cover"
                  />
                  <v-icon v-else size="40" color="onSurfaceVariant">mdi-image-area</v-icon>
                </div>
                <v-file-input
                  v-model="archivoLogin"
                  label="Subir imagen (PNG, JPG, WEBP)"
                  single-line
                  v-bind="{ accept: 'image/png,image/jpeg,image/webp,image/gif' }"
                  density="compact"
                  prepend-icon=""
                  prepend-inner-icon="mdi-upload"
                  hide-details
                  clearable
                />
              </div>
            </v-col>
          </v-row>

          <p class="text-caption font-weight-bold text-uppercase text-onSurfaceVariant mb-3">
            Textos de la pantalla de inicio de sesión
          </p>
          <v-row class="mb-2">
            <v-col cols="12">
              <AppInputWrapper id="login-panel-titulo" label="Título del panel izquierdo">
                <template #content>
                  <v-text-field
                    v-model="form.login_panel_titulo"
                    placeholder="Título principal del panel lateral"
                    aria-label="Título del panel izquierdo"
                    density="comfortable"
                    maxlength="140"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
            <v-col cols="12">
              <AppInputWrapper id="login-panel-subtitulo" label="Descripción del panel izquierdo">
                <template #content>
                  <v-textarea
                    v-model="form.login_panel_subtitulo"
                    placeholder="Descripción breve del panel lateral"
                    aria-label="Descripción del panel izquierdo"
                    density="comfortable"
                    rows="2"
                    maxlength="300"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
            <v-col cols="12" md="6">
              <AppInputWrapper id="login-form-titulo" label="Título del formulario de acceso">
                <template #content>
                  <v-text-field
                    v-model="form.login_form_titulo"
                    placeholder="Ej. Inicia sesión"
                    aria-label="Título del formulario de acceso"
                    density="comfortable"
                    maxlength="140"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
            <v-col cols="12" md="6">
              <AppInputWrapper id="login-boton-texto" label="Texto del botón principal">
                <template #content>
                  <v-text-field
                    v-model="form.login_boton_texto"
                    placeholder="Ej. Continuar"
                    aria-label="Texto del botón principal"
                    density="comfortable"
                    maxlength="80"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
            <v-col cols="12">
              <AppInputWrapper id="login-form-subtitulo" label="Subtítulo del formulario de acceso">
                <template #content>
                  <v-textarea
                    v-model="form.login_form_subtitulo"
                    placeholder="Instrucciones breves para iniciar sesión"
                    aria-label="Subtítulo del formulario de acceso"
                    density="comfortable"
                    rows="2"
                    maxlength="300"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
          </v-row>

          <p class="text-caption font-weight-bold text-uppercase text-onSurfaceVariant mb-3">
            Textos de la pantalla de solicitud de cuenta (registro)
          </p>
          <v-row>
            <v-col cols="12">
              <AppInputWrapper id="registro-form-titulo" label="Título del formulario de registro">
                <template #content>
                  <v-text-field
                    v-model="form.registro_form_titulo"
                    placeholder="Ej. Solicitar acceso"
                    aria-label="Título del formulario de registro"
                    density="comfortable"
                    maxlength="140"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
            <v-col cols="12">
              <AppInputWrapper id="registro-form-subtitulo" label="Subtítulo del formulario de registro">
                <template #content>
                  <v-textarea
                    v-model="form.registro_form_subtitulo"
                    placeholder="Instrucciones breves para solicitar una cuenta"
                    aria-label="Subtítulo del formulario de registro"
                    density="comfortable"
                    rows="2"
                    maxlength="300"
                  />
                </template>
              </AppInputWrapper>
            </v-col>
          </v-row>
        </v-col>

        <!-- Columna derecha: vista previa en vivo -->
        <v-col cols="12" lg="5">
          <p class="text-caption font-weight-bold text-uppercase text-onSurfaceVariant mb-3">
            Vista previa en vivo del login
          </p>
          <div class="preview-login border rounded-xl overflow-hidden">
            <div class="preview-login__panel pa-6 d-flex flex-column align-center justify-center text-center" :style="estiloPreviewPanel">
              <img v-if="previewLogoUrl" :src="previewLogoUrl" alt="Logo" class="preview-login__logo mb-3" />
              <v-icon v-else size="48" color="white" class="mb-3">mdi-message-text-outline</v-icon>
              <p class="text-subtitle-1 font-weight-bold text-white mb-1">
                {{ form.login_panel_titulo || form.nombre_plataforma }}
              </p>
              <p class="text-caption text-white mb-2" style="opacity: 0.9">
                {{ form.login_panel_subtitulo }}
              </p>
              <span class="text-caption text-white" style="opacity: 0.78">
                {{ form.nombre_institucion }}
              </span>
            </div>

            <div class="pa-6 bg-surface text-center">
              <p class="text-subtitle-1 font-weight-bold text-onSurface mb-1">{{ form.login_form_titulo }}</p>
              <p class="text-caption text-onSurfaceVariant mb-4">{{ form.login_form_subtitulo }}</p>
              <div class="pa-2 rounded border text-left text-caption text-onSurfaceVariant mb-3">
                correo@institucion.edu
              </div>
              <v-btn color="primary" block size="small" rounded="lg" class="pointer-events-none">
                {{ form.login_boton_texto }}
              </v-btn>
            </div>
          </div>
        </v-col>
      </v-row>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from "vue";
import { useMutation } from "@tanstack/vue-query";
import type { AxiosError } from "axios";
import { actualizarAparienciaSistema } from "@/modules/configuracion/api/apariencia";
import { useAparienciaStore } from "@/stores/apariencia";
import {
  apiMessagesResponsesErrorWarning,
  apiMessagesResponsesSuccess,
} from "@/shared/utils/functions/apiMessagesResponses";

defineOptions({ name: "ConfiguracionAparienciaTab" });

const aparienciaStore = useAparienciaStore();

const form = reactive({
  nombre_plataforma: "",
  nombre_institucion: "",
  login_panel_titulo: "",
  login_panel_subtitulo: "",
  login_form_titulo: "",
  login_form_subtitulo: "",
  login_boton_texto: "",
  registro_form_titulo: "",
  registro_form_subtitulo: "",
});

const archivoLogo = ref<File | File[] | null>(null);
const archivoLogin = ref<File | File[] | null>(null);
const eliminarLogo = ref(false);
const eliminarLogin = ref(false);
const blobLogoUrl = ref<string | null>(null);
const blobLoginUrl = ref<string | null>(null);

const primerArchivo = (val: File | File[] | null): File | null => {
  if (!val) return null;
  return Array.isArray(val) ? (val[0] ?? null) : val;
};

const cargarDesdeStore = () => {
  const c = aparienciaStore.config;
  form.nombre_plataforma = c.nombre_plataforma;
  form.nombre_institucion = c.nombre_institucion;
  form.login_panel_titulo = c.login_panel_titulo;
  form.login_panel_subtitulo = c.login_panel_subtitulo;
  form.login_form_titulo = c.login_form_titulo;
  form.login_form_subtitulo = c.login_form_subtitulo;
  form.login_boton_texto = c.login_boton_texto;
  form.registro_form_titulo = c.registro_form_titulo;
  form.registro_form_subtitulo = c.registro_form_subtitulo;
};

onMounted(async () => {
  await aparienciaStore.cargar();
  cargarDesdeStore();
});

watch(
  () => aparienciaStore.config,
  () => cargarDesdeStore(),
  { deep: true },
);

watch(archivoLogo, (val) => {
  if (blobLogoUrl.value) URL.revokeObjectURL(blobLogoUrl.value);
  const f = primerArchivo(val);
  blobLogoUrl.value = f ? URL.createObjectURL(f) : null;
  if (f) eliminarLogo.value = false;
});

watch(archivoLogin, (val) => {
  if (blobLoginUrl.value) URL.revokeObjectURL(blobLoginUrl.value);
  const f = primerArchivo(val);
  blobLoginUrl.value = f ? URL.createObjectURL(f) : null;
  if (f) eliminarLogin.value = false;
});

onUnmounted(() => {
  if (blobLogoUrl.value) URL.revokeObjectURL(blobLogoUrl.value);
  if (blobLoginUrl.value) URL.revokeObjectURL(blobLoginUrl.value);
});

const previewLogoUrl = computed(() => {
  if (blobLogoUrl.value) return blobLogoUrl.value;
  if (eliminarLogo.value) return null;
  return aparienciaStore.logoPrincipalUrl;
});

const previewLoginUrl = computed(() => {
  if (blobLoginUrl.value) return blobLoginUrl.value;
  if (eliminarLogin.value) return null;
  return aparienciaStore.loginImagenUrl;
});

const estiloPreviewPanel = computed(() => {
  if (!previewLoginUrl.value) return {};
  return {
    backgroundImage: `linear-gradient(145deg, rgba(15, 21, 53, 0.72) 0%, rgba(15, 21, 53, 0.58) 100%), url("${previewLoginUrl.value}")`,
    backgroundSize: "cover",
    backgroundPosition: "center",
  };
});

const quitarLogo = () => {
  archivoLogo.value = null;
  eliminarLogo.value = true;
};

const quitarImagenLogin = () => {
  archivoLogin.value = null;
  eliminarLogin.value = true;
};

const guardarMutation = useMutation({
  mutationFn: actualizarAparienciaSistema,
  onSuccess: (res) => {
    if (res.data) aparienciaStore.aplicar(res.data);
    archivoLogo.value = null;
    archivoLogin.value = null;
    eliminarLogo.value = false;
    eliminarLogin.value = false;
    apiMessagesResponsesSuccess(res.message);
  },
  onError: (e: AxiosError) => apiMessagesResponsesErrorWarning(e),
});

const guardar = () => {
  const fd = new FormData();
  fd.append("nombre_plataforma", form.nombre_plataforma);
  fd.append("nombre_institucion", form.nombre_institucion);
  fd.append("login_panel_titulo", form.login_panel_titulo);
  fd.append("login_panel_subtitulo", form.login_panel_subtitulo);
  fd.append("login_form_titulo", form.login_form_titulo);
  fd.append("login_form_subtitulo", form.login_form_subtitulo);
  fd.append("login_boton_texto", form.login_boton_texto);
  fd.append("registro_form_titulo", form.registro_form_titulo);
  fd.append("registro_form_subtitulo", form.registro_form_subtitulo);

  const logoFile = primerArchivo(archivoLogo.value);
  if (logoFile) fd.append("logo_principal", logoFile);
  if (eliminarLogo.value) fd.append("eliminar_logo_principal", "1");

  const loginFile = primerArchivo(archivoLogin.value);
  if (loginFile) fd.append("login_imagen", loginFile);
  if (eliminarLogin.value) fd.append("eliminar_login_imagen", "1");

  guardarMutation.mutate(fd);
};
</script>

<style scoped>
.borde {
  border-color: rgb(var(--v-theme-outlineVariant));
}

.caja-preview {
  height: 92px;
  background-color: rgb(var(--v-theme-surfaceVariant));
}

.img-preview-logo {
  max-height: 76px;
  max-width: 100%;
  object-fit: contain;
}

.img-preview-cover {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.preview-login__panel {
  min-height: 180px;
  background: linear-gradient(145deg, rgb(var(--v-theme-primarySoft)) 0%, rgb(var(--v-theme-primary)) 100%);
}

.preview-login__logo {
  max-height: 52px;
  max-width: 160px;
  object-fit: contain;
}

.pointer-events-none {
  pointer-events: none;
}
</style>
