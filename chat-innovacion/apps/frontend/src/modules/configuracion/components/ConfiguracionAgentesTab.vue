<template>
  <v-card variant="outlined" class="borde">
    <v-card-text>
      <div class="d-flex align-center flex-wrap ga-3 mb-4">
        <p class="text-body-2 text-onSurfaceVariant mb-0 flex-grow-1">
          Crea asistentes, adjunta documentos <code>.md</code> / <code>.json</code> que definan su comportamiento y
          asígnalos a grupos (por ejemplo, Docentes o Estudiantes).
        </p>
        <v-btn color="primary" variant="tonal" prepend-icon="mdi-file-import-outline" @click="dialogoImportar = true">
          Importar .md / .json
        </v-btn>
        <v-btn color="primary" variant="flat" prepend-icon="mdi-plus" @click="abrirNuevo">
          Nuevo agente
        </v-btn>
      </div>

      <v-alert v-if="mensajeError" type="error" variant="tonal" class="mb-4" closable @click:close="mensajeError = ''">
        {{ mensajeError }}
      </v-alert>

      <div class="overflow-x-auto">
        <v-data-table
          :headers="cabeceras"
          :items="agentes"
          :loading="cargando"
          item-value="id"
          density="comfortable"
          :items-per-page="25"
        >
          <template #[`item.activo`]="{ item }">
            <v-switch
              :model-value="item.activo"
              color="primary"
              density="compact"
              hide-details
              :aria-label="`Activar el agente ${item.nombre}`"
              @update:model-value="alternarEstado(item, $event)"
            />
          </template>

          <template #[`item.grupos`]="{ item }">
            <div class="d-flex flex-wrap ga-1">
              <v-chip v-for="g in item.grupos ?? []" :key="g.id" size="x-small" color="primary" variant="tonal">
                {{ g.nombre }}
              </v-chip>
              <v-chip v-if="!(item.grupos?.length)" size="x-small" color="info" variant="outlined">
                General (todos)
              </v-chip>
            </div>
          </template>

          <template #[`item.archivos`]="{ item }">
            <span class="text-body-2 text-onSurfaceVariant">{{ item.archivos.length }} doc(s)</span>
          </template>

          <template #[`item.version_activa`]="{ item }">
            <v-chip size="x-small" color="primary" variant="outlined">v{{ item.version_activa ?? 1 }}</v-chip>
          </template>

          <template #[`item.acciones`]="{ item }">
            <v-btn size="small" color="primary" variant="text" prepend-icon="mdi-pencil-outline" @click="abrirEditar(item)">
              Editar / Versiones
            </v-btn>
          </template>
        </v-data-table>
      </div>
    </v-card-text>

    <AgenteEditorDialog
      v-model:show="dialogoEditor"
      :agente="agenteEditando"
      :modelos="modelos"
      :grupos="grupos"
      :herramientas="herramientas"
      @guardado="cargarTodo"
    />

    <AgenteImportarDialog
      v-model:show="dialogoImportar"
      :grupos="grupos"
      @importado="cargarTodo"
    />
  </v-card>
</template>

<script setup lang="ts">
import { onMounted, ref } from "vue";
import AgenteEditorDialog from "@/modules/configuracion/components/AgenteEditorDialog.vue";
import AgenteImportarDialog from "@/modules/configuracion/components/AgenteImportarDialog.vue";
import {
  cambiarEstadoAgente,
  fetchCatalogoAgentes,
  fetchGrupos,
} from "@/modules/configuracion/api/configuracionAgentes";
import { fetchHerramientas } from "@/modules/agentes/api/motorAgente";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";
import type { IHerramientaCatalogo } from "@/modules/agentes/types/IAgenteMotor";
import type { IAgenteAdmin, IGrupo } from "@/modules/configuracion/types/IConfiguracionAgentes";

defineProps<{
  modelos: IModeloIa[];
}>();

const cabeceras = [
  { title: "Activo", key: "activo", sortable: false, width: 100 },
  { title: "Nombre", key: "nombre" },
  { title: "Grupos", key: "grupos", sortable: false },
  { title: "Docs (.md/.json)", key: "archivos", sortable: false },
  { title: "Versión", key: "version_activa", width: 90 },
  { title: "Acciones", key: "acciones", sortable: false, align: "end" as const },
];

const agentes = ref<IAgenteAdmin[]>([]);
const grupos = ref<IGrupo[]>([]);
const herramientas = ref<IHerramientaCatalogo[]>([]);
const cargando = ref(false);
const mensajeError = ref("");
const dialogoEditor = ref(false);
const dialogoImportar = ref(false);
const agenteEditando = ref<IAgenteAdmin | null>(null);

const cargarTodo = async () => {
  cargando.value = true;
  mensajeError.value = "";
  try {
    const [listaAgentes, listaGrupos, listaHerramientas] = await Promise.all([
      fetchCatalogoAgentes(),
      fetchGrupos(),
      fetchHerramientas(),
    ]);
    agentes.value = listaAgentes;
    grupos.value = listaGrupos;
    herramientas.value = listaHerramientas;
  } catch {
    mensajeError.value = "No se pudo cargar el catálogo de agentes.";
  } finally {
    cargando.value = false;
  }
};

const abrirNuevo = () => {
  agenteEditando.value = null;
  dialogoEditor.value = true;
};

const abrirEditar = (agente: IAgenteAdmin) => {
  agenteEditando.value = agente;
  dialogoEditor.value = true;
};

const alternarEstado = async (agente: IAgenteAdmin, activo: boolean | null) => {
  try {
    await cambiarEstadoAgente(agente.id, activo === true);
    agente.activo = activo === true;
  } catch {
    mensajeError.value = "No se pudo cambiar el estado del agente.";
  }
};

onMounted(() => {
  void cargarTodo();
});
</script>

<style scoped>
.borde {
  border-color: rgb(var(--v-theme-outlineVariant));
}
</style>
