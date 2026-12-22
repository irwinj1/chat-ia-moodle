<template>
  <v-row>
    <v-col cols="12" md="4">
      <v-card variant="outlined" class="borde h-100">
        <v-card-text>
          <div class="d-flex align-center justify-space-between mb-3">
            <span class="text-subtitle-1 text-onSurface font-weight-medium">Grupos</span>
            <v-btn size="small" color="primary" variant="flat" prepend-icon="mdi-plus" @click="dialogoNuevo = true">
              Nuevo grupo
            </v-btn>
          </div>
          <v-list v-if="grupos.length" density="compact" nav>
            <v-list-item
              v-for="grupo in grupos"
              :key="grupo.id"
              :active="grupo.id === grupoId"
              :title="grupo.nombre"
              :subtitle="`${grupo.agentes_count} agente(s) · ${grupo.usuarios_count} usuario(s)`"
              @click="seleccionarGrupo(grupo.id)"
            >
              <template #append>
                <v-chip v-if="!grupo.activo" size="x-small" color="warning" variant="tonal">Inactivo</v-chip>
              </template>
            </v-list-item>
          </v-list>
          <p v-else class="text-body-2 text-onSurfaceVariant text-center py-4 mb-0">
            Crea grupos como «Docentes» y «Estudiantes» para segmentar agentes.
          </p>
        </v-card-text>
      </v-card>
    </v-col>

    <v-col cols="12" md="8">
      <v-card variant="outlined" class="borde h-100">
        <v-card-text>
          <v-alert v-if="mensajeError" type="error" variant="tonal" class="mb-3" closable @click:close="mensajeError = ''">
            {{ mensajeError }}
          </v-alert>
          <v-alert v-if="mensajeExito" type="success" variant="tonal" class="mb-3" closable @click:close="mensajeExito = ''">
            {{ mensajeExito }}
          </v-alert>

          <div v-if="!grupoElegido" class="text-center py-8">
            <v-icon size="48" color="primary">mdi-account-group-outline</v-icon>
            <p class="text-body-1 text-onSurface mt-3 mb-0">Elige un grupo</p>
            <p class="text-body-2 text-onSurfaceVariant">Asigna agentes y usuarios al grupo seleccionado</p>
          </div>

          <template v-else>
            <div class="d-flex align-center flex-wrap ga-3 mb-3">
              <div class="flex-grow-1">
                <p class="text-h6 text-onSurface mb-0">{{ grupoElegido.nombre }}</p>
                <p class="text-body-2 text-onSurfaceVariant mb-0">{{ grupoElegido.descripcion || "Sin descripción" }}</p>
              </div>
              <v-switch
                :model-value="grupoElegido.activo"
                color="primary"
                density="compact"
                hide-details
                label="Activo"
                @update:model-value="alternarActivoGrupo($event)"
              />
              <v-btn size="small" color="error" variant="tonal" @click="borrarGrupoActual">Eliminar</v-btn>
            </div>

            <v-alert type="info" variant="tonal" density="compact" class="mb-4">
              Un agente sin grupos es visible para todos. Al asignarlo a uno o más grupos, solo los miembros de esos
              grupos (y los administradores) podrán usarlo.
            </v-alert>

            <v-tabs v-model="subPestana" color="primary" density="compact" class="mb-3">
              <v-tab value="agentes">Agentes ({{ agentesSeleccionados.length }})</v-tab>
              <v-tab value="usuarios">Usuarios ({{ usuariosSeleccionados.length }})</v-tab>
            </v-tabs>

            <v-window v-model="subPestana">
              <v-window-item value="agentes">
                <div class="d-flex justify-end mb-2">
                  <v-btn color="primary" size="small" :loading="guardando" @click="guardarAgentes">Guardar agentes</v-btn>
                </div>
                <v-list density="compact">
                  <v-list-item v-for="ag in agentes" :key="ag.id">
                    <template #prepend>
                      <v-checkbox-btn
                        :model-value="agentesSeleccionados.includes(ag.id)"
                        color="primary"
                        @update:model-value="alternarEnLista(agentesSeleccionados, ag.id)"
                      />
                    </template>
                    <v-list-item-title>{{ ag.nombre }}</v-list-item-title>
                    <v-list-item-subtitle>{{ ag.descripcion }}</v-list-item-subtitle>
                  </v-list-item>
                </v-list>
              </v-window-item>

              <v-window-item value="usuarios">
                <div class="d-flex flex-wrap align-center ga-3 mb-2">
                  <v-text-field
                    v-model="busquedaUsuario"
                    placeholder="Buscar usuario…"
                    aria-label="Buscar usuario"
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    hide-details
                    clearable
                    class="flex-grow-1"
                  />
                  <v-btn color="primary" size="small" :loading="guardando" @click="guardarUsuarios">Guardar usuarios</v-btn>
                </div>
                <v-list density="compact">
                  <v-list-item v-for="u in usuarios" :key="u.id">
                    <template #prepend>
                      <v-checkbox-btn
                        :model-value="usuariosSeleccionados.includes(u.id)"
                        color="primary"
                        @update:model-value="alternarEnLista(usuariosSeleccionados, u.id)"
                      />
                    </template>
                    <v-list-item-title>{{ u.nombre }}</v-list-item-title>
                    <v-list-item-subtitle>{{ u.email }}</v-list-item-subtitle>
                  </v-list-item>
                </v-list>
              </v-window-item>
            </v-window>
          </template>
        </v-card-text>
      </v-card>
    </v-col>

    <v-dialog v-model="dialogoNuevo" max-width="480" scrollable>
      <v-card rounded="xl" color="surface">
        <v-card-title class="pa-4 text-h6 text-onSurface">Crear grupo</v-card-title>
        <v-card-text class="pa-4 pt-0">
          <div class="mb-3">
            <AppInputWrapper id="grupo-nombre" label="Nombre">
              <template #content>
                <v-text-field
                  v-model="nuevoNombre"
                  placeholder="Ej. Docentes"
                  aria-label="Nombre del grupo"
                  density="comfortable"
                  hide-details
                />
              </template>
            </AppInputWrapper>
          </div>
          <AppInputWrapper id="grupo-descripcion" label="Descripción (opcional)">
            <template #content>
              <v-text-field
                v-model="nuevaDescripcion"
                placeholder="Breve descripción del grupo"
                aria-label="Descripción del grupo"
                density="comfortable"
                hide-details
              />
            </template>
          </AppInputWrapper>
        </v-card-text>
        <v-card-actions class="pa-4 pt-0 flex-wrap ga-2">
          <v-spacer />
          <v-btn variant="text" color="onSurfaceVariant" @click="dialogoNuevo = false">Cancelar</v-btn>
          <v-btn color="primary" variant="flat" :loading="guardando" :disabled="!nuevoNombre.trim()" @click="guardarNuevoGrupo">
            Crear
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-row>
</template>


<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import useUsers from "@/modules/users/composables/query/useUsers";
import {
  actualizarGrupo,
  asignarAgentesAGrupo,
  asignarUsuariosAGrupo,
  crearGrupo,
  eliminarGrupo,
  fetchCatalogoAgentes,
  fetchGrupos,
} from "@/modules/configuracion/api/configuracionAgentes";
import type { IAgenteAdmin, IGrupo } from "@/modules/configuracion/types/IConfiguracionAgentes";

const grupos = ref<IGrupo[]>([]);
const agentes = ref<IAgenteAdmin[]>([]);
const grupoId = ref<number | null>(null);
const subPestana = ref("agentes");
const busquedaUsuario = ref("");
const agentesSeleccionados = ref<number[]>([]);
const usuariosSeleccionados = ref<number[]>([]);
const dialogoNuevo = ref(false);
const nuevoNombre = ref("");
const nuevaDescripcion = ref("");
const guardando = ref(false);
const mensajeError = ref("");
const mensajeExito = ref("");

const paramsUsuarios = computed(() => ({ page: 1, per_page: 100, search: busquedaUsuario.value ?? "" }));
const { data: datosUsuarios } = useUsers(paramsUsuarios);
const usuarios = computed(() => datosUsuarios.value?.data ?? []);
const grupoElegido = computed(() => grupos.value.find((g) => g.id === grupoId.value) ?? null);

const cargar = async () => {
  try {
    const [listaGrupos, listaAgentes] = await Promise.all([fetchGrupos(), fetchCatalogoAgentes()]);
    grupos.value = listaGrupos;
    agentes.value = listaAgentes;
    if (grupoId.value !== null) {
      const actual = grupos.value.find((g) => g.id === grupoId.value);
      if (actual) {
        agentesSeleccionados.value = [...(actual.agente_ids ?? [])];
        usuariosSeleccionados.value = [...(actual.usuario_ids ?? [])];
      } else {
        grupoId.value = null;
      }
    }
  } catch {
    mensajeError.value = "No se pudieron cargar los grupos.";
  }
};

const seleccionarGrupo = (id: number) => {
  grupoId.value = id;
  mensajeError.value = "";
  mensajeExito.value = "";
  const g = grupos.value.find((item) => item.id === id);
  agentesSeleccionados.value = [...(g?.agente_ids ?? [])];
  usuariosSeleccionados.value = [...(g?.usuario_ids ?? [])];
};

const alternarEnLista = (lista: number[], id: number) => {
  const idx = lista.indexOf(id);
  if (idx === -1) lista.push(id);
  else lista.splice(idx, 1);
};

const guardarNuevoGrupo = async () => {
  guardando.value = true;
  mensajeError.value = "";
  try {
    const creado = await crearGrupo({
      nombre: nuevoNombre.value.trim(),
      descripcion: nuevaDescripcion.value.trim() || undefined,
    });
    nuevoNombre.value = "";
    nuevaDescripcion.value = "";
    dialogoNuevo.value = false;
    await cargar();
    seleccionarGrupo(creado.id);
    mensajeExito.value = "Grupo creado correctamente.";
  } catch {
    mensajeError.value = "No se pudo crear el grupo (verifica que el nombre no esté duplicado).";
  } finally {
    guardando.value = false;
  }
};

const alternarActivoGrupo = async (activo: boolean | null) => {
  if (!grupoElegido.value) return;
  try {
    await actualizarGrupo(grupoElegido.value.id, { activo: activo === true });
    await cargar();
  } catch {
    mensajeError.value = "No se pudo actualizar el estado del grupo.";
  }
};

const borrarGrupoActual = async () => {
  if (!grupoElegido.value) return;
  try {
    await eliminarGrupo(grupoElegido.value.id);
    grupoId.value = null;
    await cargar();
    mensajeExito.value = "Grupo eliminado.";
  } catch {
    mensajeError.value = "No se pudo eliminar el grupo.";
  }
};

const guardarAgentes = async () => {
  if (!grupoElegido.value) return;
  guardando.value = true;
  mensajeError.value = "";
  mensajeExito.value = "";
  try {
    await asignarAgentesAGrupo(grupoElegido.value.id, [...agentesSeleccionados.value]);
    await cargar();
    mensajeExito.value = "Agentes del grupo actualizados.";
  } catch {
    mensajeError.value = "No se pudieron guardar los agentes del grupo.";
  } finally {
    guardando.value = false;
  }
};

const guardarUsuarios = async () => {
  if (!grupoElegido.value) return;
  guardando.value = true;
  mensajeError.value = "";
  mensajeExito.value = "";
  try {
    await asignarUsuariosAGrupo(grupoElegido.value.id, [...usuariosSeleccionados.value]);
    await cargar();
    mensajeExito.value = "Usuarios del grupo actualizados.";
  } catch {
    mensajeError.value = "No se pudieron guardar los usuarios del grupo.";
  } finally {
    guardando.value = false;
  }
};

onMounted(() => {
  void cargar();
});
</script>

<style scoped>
.borde {
  border-color: rgb(var(--v-theme-outlineVariant));
}
</style>
