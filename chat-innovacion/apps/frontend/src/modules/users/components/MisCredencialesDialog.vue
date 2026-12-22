<template>
  <v-dialog
    :model-value="show"
    max-width="640"
    scrollable
    aria-label="Mis credenciales e integraciones"
    @update:model-value="emit('update:show', $event)"
  >
    <v-card rounded="xl">
      <v-card-title class="d-flex align-start justify-space-between ga-2 px-4 px-sm-6 pt-5">
        <div class="d-flex align-center ga-2 min-w-0">
          <v-icon color="primary" class="flex-shrink-0">mdi-key-chain-variant</v-icon>
          <span class="text-h6 text-onSurface">Mis credenciales e integraciones</span>
        </div>
        <v-btn
          icon="mdi-close"
          variant="text"
          class="flex-shrink-0"
          aria-label="Cerrar"
          @click="emit('update:show', false)"
        />
      </v-card-title>

      <v-tabs v-model="pestana" color="primary" show-arrows class="px-4 px-sm-6">
        <v-tab value="litellm">
          <v-icon start size="18">mdi-key-outline</v-icon>
          API Key LiteLLM
        </v-tab>
        <v-tab value="moodle">
          <v-icon start size="18">mdi-school-outline</v-icon>
          Moodle
        </v-tab>
      </v-tabs>
      <v-divider />

      <v-card-text class="px-4 px-sm-6 py-5">
        <v-window v-model="pestana">
          <!-- ── Pestaña 1: API Key personal de LiteLLM ── -->
          <v-window-item value="litellm">
            <p class="text-body-2 text-onSurfaceVariant mb-4">
              Configura tu propia Virtual Key de LiteLLM (<code>sk-...</code>). Se guarda cifrada en el servidor, se
              usa automáticamente en tus conversaciones y nunca vuelve a mostrarse.
            </p>

            <div class="d-flex align-center justify-space-between flex-wrap ga-3 pa-3 mb-4 rounded-lg border">
              <div class="d-flex align-center ga-2">
                <v-icon :color="liteLlmConfigurada ? 'success' : 'warning'">
                  {{ liteLlmConfigurada ? "mdi-check-circle-outline" : "mdi-alert-circle-outline" }}
                </v-icon>
                <div>
                  <p class="text-body-2 font-weight-medium mb-0">
                    {{ liteLlmConfigurada ? "API Key personal configurada" : "Sin API Key personal" }}
                  </p>
                  <p class="text-caption text-onSurfaceVariant mb-0">
                    {{
                      liteLlmRequerida
                        ? "Obligatoria para generar respuestas en este entorno."
                        : "Opcional: si no la defines, se usa la clave institucional por defecto."
                    }}
                  </p>
                </div>
              </div>
              <v-btn
                v-if="liteLlmConfigurada"
                color="error"
                variant="text"
                size="small"
                :loading="guardarLiteLlm.isPending.value"
                @click="revocarLiteLlm"
              >
                Eliminar
              </v-btn>
            </div>

            <v-alert v-if="mensajeLiteLlm" type="success" variant="tonal" density="comfortable" class="mb-4">
              {{ mensajeLiteLlm }}
            </v-alert>
            <v-alert v-if="errorLiteLlm" type="error" variant="tonal" density="comfortable" class="mb-4">
              {{ errorLiteLlm }}
            </v-alert>

            <span class="etiqueta-campo-form" aria-hidden="true">Virtual Key de LiteLLM</span>
            <v-text-field
              v-model="claveLiteLlm"
              type="password"
              placeholder="sk-..."
              aria-label="Virtual Key de LiteLLM"
              autocomplete="new-password"
              :disabled="guardarLiteLlm.isPending.value"
              @keydown.enter.prevent="enviarLiteLlm"
            />

            <v-checkbox
              v-model="validarContraLiteLlm"
              label="Validar la clave contra LiteLLM antes de guardar"
              color="primary"
              density="compact"
              hide-details
              class="mb-4"
            />

            <v-btn
              color="primary"
              block
              :loading="guardarLiteLlm.isPending.value"
              :disabled="claveLiteLlm.trim() === ''"
              @click="enviarLiteLlm"
            >
              {{ liteLlmConfigurada ? "Actualizar API Key" : "Guardar API Key" }}
            </v-btn>
          </v-window-item>

          <!-- ── Pestaña 2: Conexión personal de Moodle ── -->
          <v-window-item value="moodle">
            <p class="text-body-2 text-onSurfaceVariant mb-4">
              Conecta tu cuenta personal de Moodle usando tu token Web Service. Se valida con Moodle, se guarda cifrado
              y nunca se expone al navegador.
            </p>

            <v-alert v-if="mensajeMoodle" type="success" variant="tonal" density="comfortable" class="mb-4">
              {{ mensajeMoodle }}
            </v-alert>
            <v-alert v-if="errorMoodle" type="error" variant="tonal" density="comfortable" class="mb-4">
              {{ errorMoodle }}
            </v-alert>

            <template v-if="conexionesMoodle.length">
              <p class="text-subtitle-2 mb-2">Cuentas conectadas</p>
              <v-list density="compact" class="border rounded-lg mb-4">
                <v-list-item v-for="c in conexionesMoodle" :key="c.instance_key">
                  <v-list-item-title>{{ c.fullname }}</v-list-item-title>
                  <v-list-item-subtitle>
                    {{ c.username }} · {{ c.instance_key }}
                    <span v-if="c.status === 'revoked'"> · Revocada</span>
                  </v-list-item-subtitle>
                  <template #append>
                    <v-btn
                      v-if="c.status === 'active'"
                      color="error"
                      variant="text"
                      size="small"
                      :loading="revocarMoodle.isPending.value"
                      @click="revocarMoodle.mutate(c.instance_key)"
                    >
                      Revocar
                    </v-btn>
                  </template>
                </v-list-item>
              </v-list>
            </template>

            <span class="etiqueta-campo-form" aria-hidden="true">Instancia Moodle</span>
            <v-select
              v-model="instanceKey"
              :items="instanciasMoodle"
              item-title="name"
              item-value="key"
              placeholder="Selecciona una instancia Moodle"
              aria-label="Instancia Moodle"
              :loading="cargandoInstancias"
              :disabled="instanciasMoodle.length === 0 || conectarMoodle.isPending.value"
              class="mb-2"
            />
            <span class="etiqueta-campo-form" aria-hidden="true">Token personal de Moodle</span>
            <v-text-field
              v-model="tokenMoodle"
              type="password"
              placeholder="Token Web Service de 32 caracteres (no pat_…)"
              hint="Obtén tu token en Moodle → Preferencias → Llaves de seguridad (Servicios web)."
              persistent-hint
              aria-label="Token personal de Moodle"
              autocomplete="new-password"
              :disabled="!instanceKey || conectarMoodle.isPending.value"
              @keydown.enter.prevent="enviarMoodle"
            />
            <p v-if="instanciasMoodle.length === 0 && !cargandoInstancias" class="text-body-2 text-warning mb-3">
              No hay instancias Moodle autorizadas configuradas en el servidor.
            </p>

            <v-btn
              color="primary"
              block
              :loading="conectarMoodle.isPending.value"
              :disabled="!instanceKey || tokenMoodle.trim() === ''"
              @click="enviarMoodle"
            >
              Conectar y validar Moodle
            </v-btn>
          </v-window-item>
        </v-window>
      </v-card-text>

      <v-card-actions class="px-6 pb-5">
        <v-spacer />
        <v-btn variant="text" color="onSurfaceVariant" @click="emit('update:show', false)">Cerrar</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useMutation, useQuery, useQueryClient } from "@tanstack/vue-query";
import type { AxiosError } from "axios";
import { actualizarMiLiteLlmKey, fetchMiLiteLlmKey } from "@/modules/users/api/perfilCredenciales";
import {
  addMoodleConnection,
  deleteMoodleConnection,
  fetchMoodleConnections,
  fetchMoodleInstances,
} from "@/modules/moodle/api/moodle";
import type { IMoodleConnection, IMoodleInstance } from "@/modules/moodle/types/IMoodle";

defineOptions({ name: "MisCredencialesDialog" });

const props = withDefaults(
  defineProps<{
    show: boolean;
    initialTab?: "litellm" | "moodle";
  }>(),
  { initialTab: "litellm" },
);

const emit = defineEmits<{ (_event: "update:show", _show: boolean): void }>();

const queryClient = useQueryClient();
const enabled = computed(() => props.show);
const pestana = ref<"litellm" | "moodle">(props.initialTab);

// Estado LiteLLM
const claveLiteLlm = ref("");
const validarContraLiteLlm = ref(true);
const mensajeLiteLlm = ref("");
const errorLiteLlm = ref("");

// Estado Moodle
const instanceKey = ref<string | null>(null);
const tokenMoodle = ref("");
const mensajeMoodle = ref("");
const errorMoodle = ref("");

const { data: datosLiteLlm } = useQuery({
  queryKey: ["perfil", "litellm-virtual-key"],
  queryFn: fetchMiLiteLlmKey,
  enabled,
});

const { data: datosInstancias, isFetching: cargandoInstancias } = useQuery({
  queryKey: ["moodle", "instances"],
  queryFn: fetchMoodleInstances,
  enabled,
});

const { data: datosConexiones } = useQuery({
  queryKey: ["moodle", "connections"],
  queryFn: fetchMoodleConnections,
  enabled,
});

const liteLlmConfigurada = computed(() => datosLiteLlm.value?.data?.configured ?? false);
const liteLlmRequerida = computed(() => datosLiteLlm.value?.data?.required ?? false);
const instanciasMoodle = computed<IMoodleInstance[]>(() => datosInstancias.value ?? []);
const conexionesMoodle = computed<IMoodleConnection[]>(() => datosConexiones.value ?? []);

watch(
  () => props.show,
  (open) => {
    if (!open) return;
    pestana.value = props.initialTab;
    mensajeLiteLlm.value = "";
    errorLiteLlm.value = "";
    mensajeMoodle.value = "";
    errorMoodle.value = "";
    claveLiteLlm.value = "";
    tokenMoodle.value = "";
  },
);

watch(
  instanciasMoodle,
  (lista) => {
    if (instanceKey.value === null && lista.length > 0) instanceKey.value = lista[0].key;
  },
  { immediate: true },
);

const guardarLiteLlm = useMutation({
  mutationFn: ({ key, validar }: { key: string | null; validar: boolean }) => actualizarMiLiteLlmKey(key, validar),
  onSuccess: async (res) => {
    claveLiteLlm.value = "";
    errorLiteLlm.value = "";
    mensajeLiteLlm.value = res.message;
    await queryClient.invalidateQueries({ queryKey: ["perfil", "litellm-virtual-key"] });
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensajeLiteLlm.value = "";
    errorLiteLlm.value =
      cause.response?.data?.message ?? "No se pudo validar o guardar tu API Key de LiteLLM";
  },
});

const conectarMoodle = useMutation({
  mutationFn: addMoodleConnection,
  onSuccess: async () => {
    tokenMoodle.value = "";
    errorMoodle.value = "";
    mensajeMoodle.value = "Conexión con Moodle validada y guardada";
    await queryClient.invalidateQueries({ queryKey: ["moodle", "connections"] });
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensajeMoodle.value = "";
    errorMoodle.value = cause.response?.data?.message ?? "No se pudo validar la conexión con Moodle";
  },
});

const revocarMoodle = useMutation({
  mutationFn: deleteMoodleConnection,
  onSuccess: async () => {
    errorMoodle.value = "";
    mensajeMoodle.value = "Conexión de Moodle revocada";
    await queryClient.invalidateQueries({ queryKey: ["moodle", "connections"] });
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensajeMoodle.value = "";
    errorMoodle.value = cause.response?.data?.message ?? "No se pudo revocar la conexión";
  },
});

const enviarLiteLlm = () => {
  if (claveLiteLlm.value.trim() === "") return;
  mensajeLiteLlm.value = "";
  errorLiteLlm.value = "";
  guardarLiteLlm.mutate({ key: claveLiteLlm.value.trim(), validar: validarContraLiteLlm.value });
};

const revocarLiteLlm = () => {
  mensajeLiteLlm.value = "";
  errorLiteLlm.value = "";
  guardarLiteLlm.mutate({ key: null, validar: false });
};

const enviarMoodle = () => {
  if (!instanceKey.value || tokenMoodle.value.trim() === "") return;
  mensajeMoodle.value = "";
  errorMoodle.value = "";
  conectarMoodle.mutate({ instance_key: instanceKey.value, token: tokenMoodle.value.trim() });
};
</script>
