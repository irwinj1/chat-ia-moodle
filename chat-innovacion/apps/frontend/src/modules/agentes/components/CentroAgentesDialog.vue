<template>
  <v-dialog :model-value="show" max-width="960" scrollable @update:model-value="emit('update:show', $event)">
    <v-card rounded="xl" color="surface">
      <v-card-title class="d-flex align-start justify-space-between ga-2 pa-4">
        <div class="d-flex align-center ga-2 min-w-0">
          <v-icon color="primary" class="flex-shrink-0">mdi-robot-outline</v-icon>
          <span class="text-h6 text-onSurface">Centro de Agentes, Aprobaciones y Workspace</span>
        </div>
        <v-btn
          icon="mdi-close"
          variant="text"
          class="flex-shrink-0"
          aria-label="Cerrar centro de agentes"
          @click="emit('update:show', false)"
        />
      </v-card-title>

      <v-tabs v-model="pestana" color="primary" show-arrows class="px-2 px-sm-4">
        <v-tab value="aprobaciones">Aprobaciones ({{ aprobacionesPendientes.length }})</v-tab>
        <v-tab value="evaluaciones">Evaluaciones IA ({{ evaluaciones.length }})</v-tab>
        <v-tab value="ejecuciones">Ejecuciones ({{ ejecuciones.length }})</v-tab>
        <v-tab value="workspace">Workspace y Memoria</v-tab>
        <v-tab value="consumo">Consumo y Auditoría</v-tab>
      </v-tabs>

      <v-card-text class="pa-4">
        <v-alert v-if="mensajeError" type="error" variant="tonal" class="mb-4" closable @click:close="mensajeError = ''">
          {{ mensajeError }}
        </v-alert>
        <v-alert v-if="mensajeExito" type="success" variant="tonal" class="mb-4" closable @click:close="mensajeExito = ''">
          {{ mensajeExito }}
        </v-alert>

        <v-window v-model="pestana">
          <v-window-item value="aprobaciones">
            <div v-if="!aprobaciones.length" class="text-body-2 text-onSurfaceVariant pa-4">
              No hay solicitudes de aprobación de herramientas Tipo B.
            </div>
            <v-list v-else density="comfortable">
              <v-list-item v-for="item in aprobaciones" :key="item.id" class="mb-2">
                <v-list-item-title class="font-weight-medium text-onSurface">{{ item.resumen }}</v-list-item-title>
                <v-list-item-subtitle class="text-onSurfaceVariant">
                  {{ item.herramienta_nombre }} · Estado: {{ item.estado }}
                </v-list-item-subtitle>
                <template v-if="item.estado === 'pendiente'" #append>
                  <div class="d-flex ga-2">
                    <v-btn size="small" color="primary" variant="flat" :loading="procesando" @click="aprobar(item.id)">
                      Aprobar
                    </v-btn>
                    <v-btn size="small" color="error" variant="tonal" :loading="procesando" @click="rechazar(item.id)">
                      Rechazar
                    </v-btn>
                  </div>
                </template>
              </v-list-item>
            </v-list>
          </v-window-item>

          <v-window-item value="evaluaciones">
            <div v-if="!evaluaciones.length" class="text-body-2 text-onSurfaceVariant pa-4">
              No tienes propuestas de evaluación académica pendientes ni históricas.
            </div>
            <v-list v-else density="comfortable">
              <v-list-item v-for="ev in evaluaciones" :key="ev.id" class="mb-2">
                <v-list-item-title class="font-weight-medium text-onSurface">
                  Entrega #{{ ev.submission_id }} (Tarea #{{ ev.assignment_id }}) — Nota:
                  {{ ev.grade_final ?? ev.grade_proposed ?? "-" }} / {{ ev.max_grade }}
                </v-list-item-title>
                <v-list-item-subtitle class="text-onSurfaceVariant">
                  Estado: {{ ev.status }} · {{ ev.feedback || "Sin retroalimentación" }}
                </v-list-item-subtitle>
                <template v-if="ev.status === 'pending' || ev.status === 'modified'" #append>
                  <div class="d-flex ga-2">
                    <v-btn size="small" color="primary" variant="flat" :loading="procesando" @click="aprobarEvaluacion(ev.id)">
                      Aprobar y publicar
                    </v-btn>
                    <v-btn size="small" color="error" variant="tonal" :loading="procesando" @click="rechazarEvaluacion(ev.id)">
                      Rechazar
                    </v-btn>
                  </div>
                </template>
              </v-list-item>
            </v-list>
          </v-window-item>

          <v-window-item value="ejecuciones">
            <div v-if="!ejecuciones.length" class="text-body-2 text-onSurfaceVariant pa-4">
              Aún no has ejecutado agentes con herramientas.
            </div>
            <v-list v-else density="comfortable">
              <v-list-item v-for="ej in ejecuciones" :key="ej.id" class="mb-2">
                <v-list-item-title class="font-weight-medium text-onSurface">
                  #{{ ej.id }} · {{ ej.agente_nombre || "Agente" }} — {{ ej.estado }}
                </v-list-item-title>
                <v-list-item-subtitle class="text-onSurfaceVariant">
                  {{ ej.mensaje_entrada }} (Iteraciones: {{ ej.iteraciones }}, Herramientas: {{ ej.llamadas_herramienta }})
                </v-list-item-subtitle>
                <template
                  v-if="ej.estado === 'en_ejecucion' || ej.estado === 'esperando_aprobacion'"
                  #append
                >
                  <v-btn size="small" color="error" variant="tonal" :loading="procesando" @click="cancelarEjecucion(ej.id)">
                    Cancelar
                  </v-btn>
                </template>
              </v-list-item>
            </v-list>
          </v-window-item>

          <v-window-item value="workspace">
            <div class="mb-4">
              <p class="text-subtitle-2 text-onSurface mb-2">Guardar memoria privada del docente</p>
              <v-row dense align="center">
                <v-col cols="12" sm="5">
                  <v-text-field
                    v-model="nuevaClave"
                    placeholder="Clave (ej. estilo_rubrica)"
                    aria-label="Clave de memoria"
                    density="compact"
                    hide-details
                  />
                </v-col>
                <v-col cols="12" sm="5">
                  <v-text-field
                    v-model="nuevoContenido"
                    placeholder="Contenido de la memoria"
                    aria-label="Contenido de memoria"
                    density="compact"
                    hide-details
                  />
                </v-col>
                <v-col cols="12" sm="2">
                  <v-btn color="primary" variant="flat" block :loading="procesando" @click="agregarMemoria">
                    Guardar
                  </v-btn>
                </v-col>
              </v-row>
            </div>

            <p class="text-subtitle-2 text-onSurface mb-2">Memorias guardadas ({{ memorias.length }})</p>
            <v-list density="compact" class="mb-4">
              <v-list-item v-for="mem in memorias" :key="mem.id">
                <v-list-item-title class="text-onSurface">{{ mem.clave }}</v-list-item-title>
                <v-list-item-subtitle class="text-onSurfaceVariant">{{ mem.contenido }}</v-list-item-subtitle>
                <template #append>
                  <v-btn
                    icon="mdi-delete-outline"
                    size="small"
                    variant="text"
                    aria-label="Eliminar memoria"
                    @click="borrarMemoria(mem.id)"
                  />
                </template>
              </v-list-item>
            </v-list>

            <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-2">
              <p class="text-subtitle-2 text-onSurface mb-0">Archivos privados del workspace ({{ archivos.length }})</p>
              <div class="d-flex align-center ga-2">
                <input
                  ref="inputArchivoWorkspace"
                  type="file"
                  aria-label="Seleccionar archivo para subir al workspace"
                  accept=".md,.json,.txt,.csv,.pdf,.docx,.xlsx"
                  class="d-none"
                  @change="alSeleccionarArchivoWorkspace"
                />
                <v-btn
                  size="small"
                  color="primary"
                  variant="tonal"
                  prepend-icon="mdi-upload"
                  :loading="procesando"
                  @click="abrirSelectorArchivoWorkspace"
                >
                  Subir archivo (.md, .json, .pdf…)
                </v-btn>
              </div>
            </div>
            <v-list density="compact">
              <v-list-item v-for="arch in archivos" :key="arch.id">
                <v-list-item-title class="text-onSurface">{{ arch.nombre_original }}</v-list-item-title>
                <v-list-item-subtitle class="text-onSurfaceVariant">
                  {{ arch.tamano_bytes }} bytes · {{ arch.mime_type }}
                </v-list-item-subtitle>
                <template #append>
                  <v-btn
                    icon="mdi-delete-outline"
                    size="small"
                    variant="text"
                    aria-label="Eliminar archivo"
                    @click="borrarArchivo(arch.id)"
                  />
                </template>
              </v-list-item>
            </v-list>
          </v-window-item>

          <v-window-item value="consumo">
            <div v-if="consumo" class="d-flex flex-wrap ga-4 mb-4">
              <v-chip color="primary" variant="tonal">Tokens hoy: {{ consumo.tokens_hoy }}</v-chip>
              <v-chip color="primary" variant="tonal">Límite diario: {{ consumo.limite_diario_tokens || "Sin tope" }}</v-chip>
              <v-chip color="primary" variant="tonal">Ejecuciones hoy: {{ consumo.ejecuciones_agente_hoy }}</v-chip>
            </div>
            <p class="text-subtitle-2 text-onSurface mb-2">Eventos recientes de auditoría</p>
            <v-list density="compact">
              <v-list-item v-for="ev in auditoria" :key="ev.id">
                <v-list-item-title class="text-onSurface">{{ ev.accion }}</v-list-item-title>
                <v-list-item-subtitle class="text-onSurfaceVariant">
                  {{ ev.recurso_tipo }} #{{ ev.recurso_id ?? "-" }} · {{ ev.created_at ?? "" }}
                </v-list-item-subtitle>
              </v-list-item>
            </v-list>
          </v-window-item>
        </v-window>
      </v-card-text>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useQueryClient } from "@tanstack/vue-query";
import {
  aprobarAccionAgente,
  cancelarEjecucionAgente,
  eliminarArchivoWorkspace,
  eliminarMemoriaAgente,
  fetchAprobaciones,
  fetchArchivosWorkspace,
  fetchAuditoria,
  fetchEjecucionesAgente,
  fetchMemoriasAgente,
  fetchMiConsumo,
  guardarMemoriaAgente,
  rechazarAccionAgente,
  subirArchivoWorkspace,
} from "@/modules/agentes/api/motorAgente";
import {
  approveMoodleGradeEvaluation,
  fetchMoodleGradeEvaluations,
  rejectMoodleGradeEvaluation,
} from "@/modules/moodle/api/moodle";
import type {
  IAprobacionEjecucion,
  IArchivoWorkspace,
  IEjecucionAgente,
  IEventoAuditoria,
  IMemoriaAgente,
  IResumenConsumo,
} from "@/modules/agentes/types/IAgenteMotor";
import type { IMoodleGradeEvaluation } from "@/modules/moodle/types/IMoodle";

const props = defineProps<{ show: boolean }>();
const emit = defineEmits<{ (_e: "update:show", _value: boolean): void }>();
const queryClient = useQueryClient();

const pestana = ref("aprobaciones");
const procesando = ref(false);
const mensajeError = ref("");
const mensajeExito = ref("");

const aprobaciones = ref<IAprobacionEjecucion[]>([]);
const ejecuciones = ref<IEjecucionAgente[]>([]);
const evaluaciones = ref<IMoodleGradeEvaluation[]>([]);
const archivos = ref<IArchivoWorkspace[]>([]);
const memorias = ref<IMemoriaAgente[]>([]);
const consumo = ref<IResumenConsumo | null>(null);
const auditoria = ref<IEventoAuditoria[]>([]);

const nuevaClave = ref("");
const nuevoContenido = ref("");
const inputArchivoWorkspace = ref<HTMLInputElement | null>(null);

const aprobacionesPendientes = computed(() => aprobaciones.value.filter((a) => a.estado === "pendiente"));

const cargarTodo = async () => {
  mensajeError.value = "";
  try {
    const [ap, ej, ev, ar, me, co, au] = await Promise.all([
      fetchAprobaciones(),
      fetchEjecucionesAgente(),
      fetchMoodleGradeEvaluations(),
      fetchArchivosWorkspace(),
      fetchMemoriasAgente(),
      fetchMiConsumo(),
      fetchAuditoria(),
    ]);
    aprobaciones.value = ap;
    ejecuciones.value = ej;
    evaluaciones.value = ev;
    archivos.value = ar;
    memorias.value = me;
    consumo.value = co;
    auditoria.value = au;
  } catch {
    mensajeError.value = "No se pudo cargar la información del centro de agentes.";
  }
};

watch(
  () => props.show,
  (abierto) => {
    if (abierto) void cargarTodo();
  },
  { immediate: true },
);

const ejecutarConFeedback = async (fn: () => Promise<void>, exito: string) => {
  procesando.value = true;
  mensajeError.value = "";
  mensajeExito.value = "";
  try {
    await fn();
    mensajeExito.value = exito;
  } catch (err: unknown) {
    const detalle = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
    mensajeError.value = detalle || "Ocurrió un error al procesar la solicitud.";
  } finally {
    await Promise.all([
      cargarTodo(),
      queryClient.invalidateQueries({ queryKey: ["mensajes"] }),
      queryClient.invalidateQueries({ queryKey: ["conversaciones"] }),
    ]);
    procesando.value = false;
  }
};

const aprobar = (id: number) =>
  ejecutarConFeedback(() => aprobarAccionAgente(id).then(() => undefined), "Acción aprobada y ejecutada.");
const rechazar = (id: number) =>
  ejecutarConFeedback(() => rechazarAccionAgente(id).then(() => undefined), "Acción rechazada.");
const cancelarEjecucion = (id: number) =>
  ejecutarConFeedback(() => cancelarEjecucionAgente(id).then(() => undefined), "Ejecución cancelada.");
const aprobarEvaluacion = (id: number) =>
  ejecutarConFeedback(
    () => approveMoodleGradeEvaluation(id).then(() => undefined),
    "Calificación aprobada y publicada en Moodle.",
  );
const rechazarEvaluacion = (id: number) =>
  ejecutarConFeedback(
    () => rejectMoodleGradeEvaluation(id).then(() => undefined),
    "Propuesta de evaluación rechazada.",
  );
const borrarMemoria = (id: number) => ejecutarConFeedback(() => eliminarMemoriaAgente(id), "Memoria eliminada.");
const borrarArchivo = (id: number) => ejecutarConFeedback(() => eliminarArchivoWorkspace(id), "Archivo eliminado.");

const agregarMemoria = async () => {
  if (!nuevaClave.value.trim() || !nuevoContenido.value.trim()) return;
  await ejecutarConFeedback(async () => {
    await guardarMemoriaAgente({ clave: nuevaClave.value.trim(), contenido: nuevoContenido.value.trim() });
    nuevaClave.value = "";
    nuevoContenido.value = "";
  }, "Memoria guardada.");
};

const abrirSelectorArchivoWorkspace = () => {
  inputArchivoWorkspace.value?.click();
};

const alSeleccionarArchivoWorkspace = async (event: Event) => {
  const input = event.target as HTMLInputElement;
  const archivo = input.files?.[0];
  if (!archivo) return;

  await ejecutarConFeedback(async () => {
    await subirArchivoWorkspace(archivo);
  }, `Archivo «${archivo.name}» subido al workspace.`);

  input.value = "";
};
</script>
