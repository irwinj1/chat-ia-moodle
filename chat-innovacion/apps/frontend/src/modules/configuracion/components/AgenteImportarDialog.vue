<template>
  <v-dialog :model-value="show" max-width="760" scrollable @update:model-value="emit('update:show', $event)">
    <v-card rounded="xl" color="surface">
      <v-card-title class="d-flex align-start justify-space-between ga-2 pa-4">
        <span class="text-h6 text-onSurface">Importar agentes desde .md o .json</span>
        <v-btn
          icon="mdi-close"
          variant="text"
          class="flex-shrink-0"
          aria-label="Cerrar importador"
          @click="emit('update:show', false)"
        />
      </v-card-title>

      <v-card-text class="pa-4">
        <v-alert v-if="error" type="error" variant="tonal" class="mb-4">{{ error }}</v-alert>

        <div class="d-flex flex-wrap align-center ga-3 mb-4">
          <v-btn-toggle
            v-model="formato"
            color="primary"
            base-color="onSurfaceVariant"
            variant="outlined"
            divided
            mandatory
            density="compact"
          >
            <v-btn value="json">JSON (OpenClaw / agente)</v-btn>
            <v-btn value="md">Markdown (.md)</v-btn>
          </v-btn-toggle>

          <input
            ref="inputArchivo"
            type="file"
            aria-label="Seleccionar archivo JSON o Markdown para importar agentes"
            accept=".json,.md,.txt"
            class="d-none"
            @change="cargarArchivo"
          />
          <v-btn color="primary" variant="tonal" size="small" prepend-icon="mdi-file-upload-outline" @click="abrirArchivo">
            Cargar archivo desde PC
          </v-btn>
          <span v-if="nombreArchivo" class="text-caption text-onSurfaceVariant">{{ nombreArchivo }}</span>
        </div>

        <div class="mb-3">
          <AppInputWrapper
            id="importar-contenido"
            :label="formato === 'json' ? 'Contenido JSON (openclaw.json o agente)' : 'Instrucciones en Markdown (.md)'"
          >
            <template #content>
              <v-textarea
                v-model="contenido"
                :placeholder="formato === 'json' ? 'Pega aquí el JSON del agente…' : 'Escribe o pega las instrucciones en Markdown…'"
                :aria-label="formato === 'json' ? 'Contenido JSON' : 'Instrucciones en Markdown'"
                rows="8"
                density="comfortable"
              />
            </template>
          </AppInputWrapper>
        </div>

        <div class="mb-2">
          <AppInputWrapper id="importar-grupos" label="Asignar a grupos (opcional; vacío = general)">
            <template #content>
              <v-select
                v-model="grupoIds"
                :items="grupos"
                item-title="nombre"
                item-value="id"
                placeholder="General (todos los usuarios)"
                aria-label="Asignar a grupos"
                multiple
                chips
                closable-chips
                density="comfortable"
              />
            </template>
          </AppInputWrapper>
        </div>

        <v-switch
          v-model="activar"
          color="primary"
          label="Activar agentes inmediatamente al importar"
          density="compact"
          hide-details
          class="mb-4"
        />

        <v-alert v-if="resultado" type="success" variant="tonal" class="mb-2">
          <div class="font-weight-medium mb-1">
            {{ resultado.status === "applied" ? "Importación aplicada" : "Simulación (dry-run)" }}:
            {{ resultado.counts.to_create }} nuevo(s), {{ resultado.counts.new_version }} nueva versión(es).
          </div>
          <ul class="pl-4 mb-0">
            <li v-for="ag in resultado.agents" :key="`${ag.external_id ?? ag.nombre}`">
              <strong>{{ ag.nombre }}</strong> — {{ ag.action }}
              <span v-if="ag.version"> (v{{ ag.version }})</span>
            </li>
          </ul>
        </v-alert>
      </v-card-text>

      <v-card-actions class="pa-4 pt-0 flex-wrap ga-2">
        <v-spacer />
        <v-btn variant="text" color="onSurfaceVariant" @click="emit('update:show', false)">Cerrar</v-btn>
        <v-btn color="primary" variant="tonal" :loading="cargando" :disabled="!contenido.trim()" @click="ejecutar(false)">
          Simular
        </v-btn>
        <v-btn color="primary" variant="flat" :loading="cargando" :disabled="!contenido.trim()" @click="ejecutar(true)">
          Importar y guardar
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";
import { importarAgentes } from "@/modules/configuracion/api/configuracionAgentes";
import type { IGrupo, IResultadoImportacionAgentes } from "@/modules/configuracion/types/IConfiguracionAgentes";

const props = defineProps<{
  show: boolean;
  grupos: IGrupo[];
}>();

const emit = defineEmits<{
  (_e: "update:show", _value: boolean): void;
  (_e: "importado"): void;
}>();

const formato = ref<"json" | "md">("json");
const contenido = ref("");
const nombreArchivo = ref<string | null>(null);
const grupoIds = ref<number[]>([]);
const activar = ref(true);
const cargando = ref(false);
const error = ref("");
const resultado = ref<IResultadoImportacionAgentes | null>(null);
const inputArchivo = ref<HTMLInputElement | null>(null);

watch(
  () => props.show,
  (abierto) => {
    if (abierto) {
      error.value = "";
      resultado.value = null;
    }
  },
);

const abrirArchivo = () => inputArchivo.value?.click();

const cargarArchivo = async (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  nombreArchivo.value = file.name;
  formato.value = file.name.toLowerCase().endsWith(".json") ? "json" : "md";
  contenido.value = await file.text();
  input.value = "";
};

const ejecutar = async (aplicar: boolean) => {
  cargando.value = true;
  error.value = "";
  resultado.value = null;
  try {
    resultado.value = await importarAgentes({
      formato: formato.value,
      contenido: contenido.value,
      nombre_archivo: nombreArchivo.value,
      aplicar,
      activar: activar.value,
      grupo_ids: [...grupoIds.value],
    });
    if (aplicar) {
      emit("importado");
    }
  } catch {
    error.value = "No se pudo procesar el archivo. Verifica el formato JSON o Markdown.";
  } finally {
    cargando.value = false;
  }
};
</script>
