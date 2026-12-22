<template>
  <v-dialog
    :model-value="show"
    max-width="560"
    scrollable
    aria-label="Conexión a Moodle"
    @update:model-value="emit('update:show', $event)"
  >
    <v-card rounded="xl">
      <v-card-title class="d-flex align-center justify-space-between px-4 px-sm-6 pt-5">
        <span>Conexión a Moodle</span>
        <v-btn icon="mdi-close" variant="text" aria-label="Cerrar" @click="emit('update:show', false)" />
      </v-card-title>

      <v-card-text class="px-4 px-sm-6 py-4">
        <p class="text-body-2 mb-4">
          Conecta tu cuenta personal. El token se guarda cifrado y no se muestra de nuevo.
        </p>

        <v-alert v-if="mensaje" type="success" variant="tonal" class="mb-4" role="status">
          {{ mensaje }}
        </v-alert>
        <v-alert v-if="error" type="error" variant="tonal" class="mb-4" role="alert">
          {{ error }}
        </v-alert>

        <template v-if="conexiones.length">
          <h3 class="text-subtitle-2 mb-2">Cuentas conectadas</h3>
          <v-list class="pa-0 mb-4" aria-label="Cuentas Moodle conectadas">
            <v-list-item v-for="conexion in conexiones" :key="conexion.instance_key">
              <v-list-item-title>{{ conexion.fullname }}</v-list-item-title>
              <v-list-item-subtitle>
                {{ conexion.username }} · {{ conexion.instance_key }}
                <span v-if="conexion.status === 'revoked'"> · Revocada</span>
              </v-list-item-subtitle>
              <template #append>
                <v-btn
                  v-if="conexion.status === 'active'"
                  variant="text"
                  color="error"
                  :loading="revocar.isPending.value"
                  :aria-label="`Revocar conexión ${conexion.instance_key}`"
                  @click="revocar.mutate(conexion.instance_key)"
                >
                  Revocar
                </v-btn>
              </template>
            </v-list-item>
          </v-list>
        </template>

        <template v-if="conexionActiva">
          <v-divider class="my-4" />
          <h3 class="text-subtitle-2 mb-2">Preparar creación de curso</h3>
          <p class="text-body-2 mb-3">Revisa el plan y confirma antes de enviarlo a Moodle.</p>

          <span class="etiqueta-campo-form" aria-hidden="true">Nombre del curso</span>
          <v-text-field
            v-model="nombreCurso"
            placeholder="Ej. Innovación Educativa 101"
            aria-label="Nombre del curso"
            maxlength="255"
          />
          <span class="etiqueta-campo-form" aria-hidden="true">Código corto</span>
          <v-text-field
            v-model="codigoCurso"
            placeholder="Ej. INNO101"
            aria-label="Código corto"
            maxlength="100"
          />
          <span class="etiqueta-campo-form" aria-hidden="true">Categoría</span>
          <v-select
            v-model="categoriaId"
            :items="categorias"
            item-title="name"
            item-value="id"
            placeholder="Selecciona una categoría"
            aria-label="Categoría Moodle"
            :loading="cargandoCategorias"
            :disabled="categorias.length === 0 || preparar.isPending.value"
          />
          <span class="etiqueta-campo-form" aria-hidden="true">Descripción (opcional)</span>
          <v-textarea
            v-model="resumenCurso"
            placeholder="Resumen breve del curso…"
            aria-label="Descripción (opcional)"
            rows="2"
          />

          <v-btn
            color="primary"
            block
            :loading="preparar.isPending.value"
            :disabled="!nombreCurso.trim() || !codigoCurso.trim() || !categoriaId"
            @click="prepararPlan"
          >
            Preparar creación
          </v-btn>

          <v-card v-if="operacion && operacion.status === 'pending'" variant="tonal" class="mt-4 pa-3">
            <p class="text-subtitle-2">Revisión antes de ejecutar</p>
            <p>{{ operacion.plan.fullname }} · {{ operacion.plan.shortname }}</p>
            <v-btn
              color="primary"
              block
              :loading="aprobar.isPending.value"
              @click="confirmarPlan"
            >
              Confirmar creación
            </v-btn>
          </v-card>

          <v-alert v-if="operacion?.status === 'completed'" type="success" variant="tonal" class="mt-4">
            Curso creado en Moodle (ID {{ operacion.result?.id }}).
          </v-alert>
        </template>

        <span class="etiqueta-campo-form mt-2" aria-hidden="true">Instancia Moodle</span>
        <v-select
          v-model="instanceKey"
          :items="instancias"
          item-title="name"
          item-value="key"
          placeholder="Selecciona una instancia Moodle"
          :loading="cargandoInstancias"
          :disabled="instancias.length === 0 || conectar.isPending.value"
          aria-label="Instancia Moodle"
        />
        <span class="etiqueta-campo-form" aria-hidden="true">Token personal de Moodle</span>
        <v-text-field
          v-model="token"
          type="password"
          placeholder="Token Web Service de 32 caracteres (no pat_…)"
          hint="Obtén tu token en Moodle → Preferencias → Llaves de seguridad (Servicios web)."
          persistent-hint
          autocomplete="new-password"
          aria-label="Token personal de Moodle"
          :disabled="conectar.isPending.value || !instanceKey"
          @keydown.enter.prevent="enviarConexion"
        />
        <p v-if="instancias.length === 0 && !cargandoInstancias" class="text-body-2 text-warning">
          No hay instancias Moodle autorizadas configuradas.
        </p>
      </v-card-text>

      <v-card-actions class="px-4 px-sm-6 pb-5 flex-wrap ga-2">
        <v-spacer />
        <v-btn variant="text" color="onSurfaceVariant" @click="emit('update:show', false)">Cerrar</v-btn>
        <v-btn
          color="primary"
          :loading="conectar.isPending.value"
          :disabled="!instanceKey || token.trim() === ''"
          @click="enviarConexion"
        >
          Conectar y validar
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useMutation, useQuery, useQueryClient } from "@tanstack/vue-query";
import type { AxiosError } from "axios";
import {
  addMoodleConnection,
  approveMoodleCourseOperation,
  createMoodleCourseOperation,
  deleteMoodleConnection,
  fetchMoodleCategories,
  fetchMoodleConnections,
  fetchMoodleInstances,
} from "@/modules/moodle/api/moodle";
import type {
  IMoodleCategory,
  IMoodleConnection,
  IMoodleInstance,
  IMoodleOperation,
} from "@/modules/moodle/types/IMoodle";

defineOptions({ name: "MoodleConnectionDialog" });

const props = defineProps<{ show: boolean }>();
const emit = defineEmits<{ (_event: "update:show", _show: boolean): void }>();

const queryClient = useQueryClient();
const enabled = computed(() => props.show);
const token = ref("");
const instanceKey = ref<string | null>(null);
const mensaje = ref("");
const error = ref("");
const nombreCurso = ref("");
const codigoCurso = ref("");
const categoriaId = ref<number | null>(null);
const resumenCurso = ref("");
const operacion = ref<IMoodleOperation | null>(null);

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
const instancias = computed<IMoodleInstance[]>(() => datosInstancias.value ?? []);
const conexiones = computed<IMoodleConnection[]>(() => datosConexiones.value ?? []);
const conexionActiva = computed(() =>
  conexiones.value.find((conexion) => conexion.instance_key === instanceKey.value && conexion.status === "active"),
);

const { data: datosCategorias, isFetching: cargandoCategorias } = useQuery({
  queryKey: computed(() => ["moodle", "categories", instanceKey.value]),
  queryFn: () => {
    const instancia = instanceKey.value;
    return instancia === null ? Promise.resolve([]) : fetchMoodleCategories(instancia);
  },
  enabled: computed(() => props.show && Boolean(conexionActiva.value)),
});
const categorias = computed<IMoodleCategory[]>(() => datosCategorias.value ?? []);

watch(instancias, (lista) => {
  if (instanceKey.value === null && lista.length > 0) instanceKey.value = lista[0].key;
}, { immediate: true });
watch(categorias, (lista) => {
  if (categoriaId.value === null && lista.length > 0) categoriaId.value = lista[0].id;
}, { immediate: true });
watch(instanceKey, () => {
  categoriaId.value = null;
  operacion.value = null;
});

const conectar = useMutation({
  mutationFn: addMoodleConnection,
  onSuccess: async () => {
    token.value = "";
    error.value = "";
    mensaje.value = "Conexión validada y guardada";
    await queryClient.invalidateQueries({ queryKey: ["moodle", "connections"] });
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensaje.value = "";
    error.value = cause.response?.data?.message ?? "No se pudo validar la conexión con Moodle";
  },
});

const revocar = useMutation({
  mutationFn: deleteMoodleConnection,
  onSuccess: async () => {
    mensaje.value = "Conexión revocada";
    error.value = "";
    await queryClient.invalidateQueries({ queryKey: ["moodle", "connections"] });
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensaje.value = "";
    error.value = cause.response?.data?.message ?? "No se pudo revocar la conexión";
  },
});

const preparar = useMutation({
  mutationFn: createMoodleCourseOperation,
  onSuccess: (respuesta) => {
    operacion.value = respuesta.data;
    mensaje.value = "Plan guardado; revísalo antes de confirmar";
    error.value = "";
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensaje.value = "";
    error.value = cause.response?.data?.message ?? "No se pudo preparar el curso";
  },
});

const aprobar = useMutation({
  mutationFn: approveMoodleCourseOperation,
  onSuccess: async (respuesta) => {
    operacion.value = respuesta.data;
    mensaje.value = "";
    error.value = "";
    await queryClient.invalidateQueries({ queryKey: ["moodle", "courses"] });
  },
  onError: (cause: AxiosError<{ message?: string }>) => {
    mensaje.value = "";
    error.value = cause.response?.data?.message ?? "No se pudo completar la operación Moodle";
  },
});

const prepararPlan = () => {
  if (!conexionActiva.value || !instanceKey.value || !categoriaId.value) return;

  mensaje.value = "";
  error.value = "";
  preparar.mutate({
    instance_key: instanceKey.value,
    fullname: nombreCurso.value.trim(),
    shortname: codigoCurso.value.trim(),
    category_id: categoriaId.value,
    summary: resumenCurso.value.trim(),
    visible: true,
    format: "topics",
  });
};

const confirmarPlan = () => {
  if (!operacion.value || operacion.value.status !== "pending") return;

  aprobar.mutate(operacion.value.id);
};

const enviarConexion = () => {
  if (instanceKey.value === null || token.value.trim() === "") return;

  mensaje.value = "";
  error.value = "";
  conectar.mutate({ instance_key: instanceKey.value, token: token.value.trim() });
};
</script>
