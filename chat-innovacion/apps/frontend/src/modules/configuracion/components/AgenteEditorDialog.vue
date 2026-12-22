<template>
  <v-dialog :model-value="show" max-width="880" scrollable @update:model-value="emit('update:show', $event)">
    <v-card rounded="xl" color="surface">
      <v-card-title class="d-flex align-start justify-space-between ga-2 pa-4">
        <span class="text-h6 text-onSurface">
          {{ agente ? `Editar agente: ${agente.nombre}` : "Crear nuevo agente" }}
        </span>
        <v-btn
          icon="mdi-close"
          variant="text"
          class="flex-shrink-0"
          aria-label="Cerrar editor de agente"
          @click="emit('update:show', false)"
        />
      </v-card-title>

      <v-card-text class="pa-4">
        <v-alert v-if="error" type="error" variant="tonal" class="mb-4">{{ error }}</v-alert>

        <v-row dense>
          <v-col cols="12" md="6">
            <AppInputWrapper id="agente-nombre" label="Nombre del asistente">
              <template #content>
                <v-text-field
                  v-model="form.nombre"
                  placeholder="Ej. Tutor de Investigación"
                  aria-label="Nombre del asistente"
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" md="6">
            <AppInputWrapper id="agente-descripcion" label="Descripción breve">
              <template #content>
                <v-text-field
                  v-model="form.descripcion"
                  placeholder="Qué hace este asistente"
                  aria-label="Descripción breve"
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" md="5">
            <AppInputWrapper id="agente-modelo" label="Modelo preferido (opcional)">
              <template #content>
                <v-select
                  v-model="form.modelo_id"
                  :items="modelos"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Usar el modelo del chat"
                  aria-label="Modelo preferido"
                  clearable
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" sm="6" md="3">
            <AppInputWrapper id="agente-temperatura" label="Temperatura">
              <template #content>
                <v-text-field
                  v-model.number="form.temperatura"
                  type="number"
                  step="0.1"
                  min="0"
                  max="2"
                  placeholder="0.7"
                  aria-label="Temperatura"
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" sm="6" md="4">
            <AppInputWrapper id="agente-max-tokens" label="Máx. tokens (opcional)">
              <template #content>
                <v-text-field
                  v-model.number="form.max_tokens"
                  type="number"
                  min="1"
                  placeholder="Sin límite personalizado"
                  aria-label="Máximo de tokens"
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" md="6">
            <AppInputWrapper id="agente-grupos" label="Grupos autorizados (vacío = todos)">
              <template #content>
                <v-select
                  v-model="form.grupo_ids"
                  :items="grupos"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Todos los usuarios"
                  aria-label="Grupos autorizados"
                  multiple
                  chips
                  closable-chips
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" md="6">
            <AppInputWrapper id="agente-herramientas" label="Herramientas permitidas">
              <template #content>
                <v-select
                  v-model="form.herramientas"
                  :items="herramientas"
                  item-title="nombre"
                  item-value="nombre"
                  placeholder="Sin herramientas"
                  aria-label="Herramientas permitidas"
                  multiple
                  chips
                  closable-chips
                  density="comfortable"
                />
              </template>
            </AppInputWrapper>
          </v-col>
        </v-row>
        <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-2 mt-2">
          <span class="text-subtitle-2 text-onSurface">Instrucciones principales (prompt del sistema)</span>
          <div>
            <input
              ref="inputPromptMd"
              type="file"
              aria-label="Cargar archivo Markdown al prompt del sistema"
              accept=".md,.txt"
              class="d-none"
              @change="cargarPromptDesdeArchivo"
            />
            <v-btn size="small" color="primary" variant="tonal" prepend-icon="mdi-file-document-outline" @click="abrirPromptMd">
              Cargar .md al prompt
            </v-btn>
          </div>
        </div>
        <v-textarea
          v-model="form.prompt_sistema"
          rows="6"
          density="comfortable"
          placeholder="Define el rol, tono y reglas del asistente..."
          aria-label="Instrucciones principales (prompt del sistema)"
          class="mb-4"
        />

        <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-2">
          <span class="text-subtitle-2 text-onSurface">
            Archivos de comportamiento (.md / .json) ({{ form.archivos.length }})
          </span>
          <div>
            <input
              ref="inputAdjunto"
              type="file"
              aria-label="Adjuntar archivos Markdown o JSON de comportamiento"
              accept=".md,.json,.txt"
              multiple
              class="d-none"
              @change="adjuntarArchivos"
            />
            <v-btn size="small" color="primary" variant="tonal" prepend-icon="mdi-paperclip" @click="abrirAdjunto">
              Adjuntar .md / .json
            </v-btn>
          </div>
        </div>

        <v-list v-if="form.archivos.length" density="compact" class="mb-4">
          <v-list-item v-for="(arch, idx) in form.archivos" :key="`${arch.nombre}-${idx}`">
            <v-list-item-title class="text-onSurface">{{ arch.nombre }}</v-list-item-title>
            <v-list-item-subtitle class="text-onSurfaceVariant">
              .{{ arch.tipo }} · {{ arch.contenido.length }} caracteres
            </v-list-item-subtitle>
            <template #append>
              <v-btn icon="mdi-delete-outline" size="small" variant="text" aria-label="Quitar archivo" @click="quitarArchivo(idx)" />
            </template>
          </v-list-item>
        </v-list>
        <p v-else class="text-caption text-onSurfaceVariant mb-4">
          Los documentos .md y .json adjuntos se inyectan al contexto del sistema en cada conversación.
        </p>

        <template v-if="agente && versiones.length">
          <p class="text-subtitle-2 text-onSurface mb-2">Historial de versiones ({{ versiones.length }})</p>
          <v-list density="compact">
            <v-list-item v-for="v in versiones" :key="v.id">
              <v-list-item-title class="text-onSurface">v{{ v.version }} · {{ v.nombre }}</v-list-item-title>
              <v-list-item-subtitle class="text-onSurfaceVariant">
                {{ v.publicado_at ?? "" }} · {{ v.herramientas.length }} herramienta(s) · {{ v.archivos.length }} doc(s)
              </v-list-item-subtitle>
            </v-list-item>
          </v-list>
        </template>
      </v-card-text>

      <v-card-actions class="pa-4 pt-0 flex-wrap ga-2">
        <v-spacer />
        <v-btn variant="text" color="onSurfaceVariant" @click="emit('update:show', false)">Cancelar</v-btn>
        <v-btn color="primary" variant="flat" :loading="guardando" :disabled="!esValido" @click="guardar">
          {{ agente ? "Publicar nueva versión" : "Crear agente" }}
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>


<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { crearAgente, fetchVersionesAgente, publicarVersionAgente } from "@/modules/configuracion/api/configuracionAgentes";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";
import type { IHerramientaCatalogo } from "@/modules/agentes/types/IAgenteMotor";
import type {
  IAgenteAdmin,
  IAgenteVersion,
  IArchivoComportamiento,
  IGrupo,
} from "@/modules/configuracion/types/IConfiguracionAgentes";

const props = defineProps<{
  show: boolean;
  agente: IAgenteAdmin | null;
  modelos: IModeloIa[];
  grupos: IGrupo[];
  herramientas: IHerramientaCatalogo[];
}>();

const emit = defineEmits<{
  (_e: "update:show", _value: boolean): void;
  (_e: "guardado"): void;
}>();

const form = reactive({
  nombre: "",
  descripcion: "",
  prompt_sistema: "",
  modelo_id: null as number | null,
  temperatura: 0.7,
  max_tokens: null as number | null,
  herramientas: [] as string[],
  grupo_ids: [] as number[],
  archivos: [] as IArchivoComportamiento[],
});

const versiones = ref<IAgenteVersion[]>([]);
const guardando = ref(false);
const error = ref("");
const inputPromptMd = ref<HTMLInputElement | null>(null);
const inputAdjunto = ref<HTMLInputElement | null>(null);

const esValido = computed(
  () => form.nombre.trim() !== "" && form.descripcion.trim() !== "" && form.prompt_sistema.trim() !== "",
);

const normalizarArchivos = (lista: Array<string | IArchivoComportamiento>): IArchivoComportamiento[] =>
  lista
    .filter((item): item is IArchivoComportamiento => typeof item === "object" && item !== null && "nombre" in item)
    .map((item) => ({ nombre: item.nombre, tipo: item.tipo ?? "md", contenido: item.contenido ?? "" }));

watch(
  () => [props.show, props.agente] as const,
  async ([abierto, agente]) => {
    if (!abierto) return;
    error.value = "";
    versiones.value = [];

    if (agente) {
      form.nombre = agente.nombre;
      form.descripcion = agente.descripcion;
      form.prompt_sistema = agente.prompt_sistema;
      form.modelo_id = agente.modelo_id;
      form.temperatura = agente.temperatura;
      form.max_tokens = agente.max_tokens;
      form.herramientas = [...agente.herramientas];
      form.grupo_ids = (agente.grupos ?? []).map((g) => g.id);
      form.archivos = normalizarArchivos(agente.archivos ?? []);
      try {
        versiones.value = await fetchVersionesAgente(agente.id);
      } catch {
        versiones.value = [];
      }
    } else {
      form.nombre = "";
      form.descripcion = "";
      form.prompt_sistema = "";
      form.modelo_id = null;
      form.temperatura = 0.7;
      form.max_tokens = null;
      form.herramientas = [];
      form.grupo_ids = [];
      form.archivos = [];
    }
  },
);

const abrirPromptMd = () => inputPromptMd.value?.click();
const abrirAdjunto = () => inputAdjunto.value?.click();

const cargarPromptDesdeArchivo = async (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;
  form.prompt_sistema = await file.text();
  input.value = "";
};

const adjuntarArchivos = async (event: Event) => {
  const input = event.target as HTMLInputElement;
  const files = Array.from(input.files ?? []);
  for (const file of files) {
    const ext = file.name.split(".").pop()?.toLowerCase();
    const tipo: "md" | "json" | "txt" = ext === "json" ? "json" : ext === "txt" ? "txt" : "md";
    form.archivos.push({ nombre: file.name, tipo, contenido: await file.text() });
  }
  input.value = "";
};

const quitarArchivo = (index: number) => {
  form.archivos.splice(index, 1);
};

const guardar = async () => {
  guardando.value = true;
  error.value = "";
  const payload = {
    nombre: form.nombre.trim(),
    descripcion: form.descripcion.trim(),
    prompt_sistema: form.prompt_sistema,
    modelo_id: form.modelo_id,
    temperatura: Number(form.temperatura),
    max_tokens: form.max_tokens ? Number(form.max_tokens) : null,
    herramientas: [...form.herramientas],
    grupo_ids: [...form.grupo_ids],
    archivos: form.archivos.map((a) => ({ ...a })),
  };

  try {
    if (props.agente) {
      await publicarVersionAgente(props.agente.id, payload);
    } else {
      await crearAgente({ ...payload, activo: true });
    }
    emit("guardado");
    emit("update:show", false);
  } catch {
    error.value = "No se pudo guardar el agente. Revisa los campos ingresados.";
  } finally {
    guardando.value = false;
  }
};
</script>
