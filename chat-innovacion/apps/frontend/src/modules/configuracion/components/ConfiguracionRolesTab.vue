<template>
  <v-card variant="outlined" class="borde">
    <v-card-text>
      <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-4">
        <div>
          <h2 class="text-subtitle-1 font-weight-bold text-onSurface mb-1">Roles y permisos del sistema</h2>
          <p class="text-body-2 text-onSurfaceVariant mb-0">
            Define qué puede hacer cada rol (por ejemplo: Administrador, Coordinador de Carrera, Docente, Estudiante).
            Cada usuario puede tener uno o varios roles además de permisos directos puntuales.
          </p>
        </div>
        <v-btn color="primary" prepend-icon="mdi-plus" @click="abrirNuevoRol">Nuevo rol</v-btn>
      </div>

      <v-row>
        <v-col cols="12" md="4">
          <v-list density="comfortable" nav class="border rounded-lg">
            <v-list-item
              v-for="rol in roles"
              :key="rol.id"
              :active="rol.id === rolSeleccionadoId"
              @click="seleccionarRol(rol)"
            >
              <v-list-item-title class="font-weight-medium">{{ rol.nombre }}</v-list-item-title>
              <v-list-item-subtitle>
                <code>{{ rol.codigo }}</code> · {{ rol.usuarios_count }} usuario(s)
              </v-list-item-subtitle>
              <template #append>
                <v-chip v-if="rol.es_sistema" size="x-small" variant="tonal" color="primary">Base</v-chip>
              </template>
            </v-list-item>
          </v-list>
        </v-col>

        <v-col cols="12" md="8">
          <div v-if="!rolSeleccionado" class="text-center py-10 text-onSurfaceVariant">
            <v-icon size="48" color="primary">mdi-shield-account-outline</v-icon>
            <p class="mt-3 mb-0">Selecciona un rol para ver o configurar sus permisos</p>
          </div>

          <template v-else>
            <div class="d-flex align-start justify-space-between flex-wrap ga-3 mb-4">
              <div>
                <h3 class="text-h6 font-weight-bold text-onSurface mb-1">{{ rolSeleccionado.nombre }}</h3>
                <p class="text-body-2 text-onSurfaceVariant mb-0">{{ rolSeleccionado.descripcion || "Sin descripción" }}</p>
              </div>
              <div class="d-flex ga-2">
                <v-btn
                  v-if="!rolSeleccionado.es_sistema"
                  color="error"
                  variant="text"
                  size="small"
                  prepend-icon="mdi-delete-outline"
                  :loading="eliminarMutation.isPending.value"
                  @click="borrarRol(rolSeleccionado)"
                >
                  Eliminar
                </v-btn>
                <v-btn
                  v-if="rolSeleccionado.codigo !== 'ADMIN'"
                  color="primary"
                  :disabled="!hayCambios"
                  :loading="actualizarMutation.isPending.value"
                  @click="guardarPermisos"
                >
                  Guardar permisos
                </v-btn>
              </div>
            </div>

            <v-alert
              v-if="rolSeleccionado.codigo === 'ADMIN'"
              type="info"
              variant="tonal"
              density="comfortable"
              class="mb-4"
            >
              El rol Administrador conserva siempre todos los permisos del sistema para evitar bloqueos operativos.
            </v-alert>

            <div v-for="(lista, modulo) in permisosPorModulo" :key="modulo" class="mb-4">
              <p class="text-caption font-weight-bold text-uppercase text-onSurfaceVariant mb-2">{{ modulo }}</p>
              <v-list density="compact" class="border rounded-lg">
                <v-list-item v-for="permiso in lista" :key="permiso.id">
                  <template #prepend>
                    <v-checkbox-btn
                      :model-value="
                        rolSeleccionado.codigo === 'ADMIN' || permisosSeleccionados.includes(permiso.id)
                      "
                      color="primary"
                      :disabled="rolSeleccionado.codigo === 'ADMIN'"
                      @update:model-value="alternarPermiso(permiso.id)"
                    />
                  </template>
                  <v-list-item-title>{{ permiso.nombre }}</v-list-item-title>
                  <v-list-item-subtitle>
                    <code>{{ permiso.codigo }}</code>
                    <span v-if="permiso.descripcion"> — {{ permiso.descripcion }}</span>
                  </v-list-item-subtitle>
                </v-list-item>
              </v-list>
            </div>
          </template>
        </v-col>
      </v-row>
    </v-card-text>

    <AppFormDialog
      :show="dialogoNuevo"
      title="Crear nuevo rol"
      :is-loading="crearMutation.isPending.value"
      confirm-text="Crear rol"
      deny-text="Cancelar"
      @confirm-action="guardarNuevoRol"
      @close-dialog="dialogoNuevo = false"
    >
      <template #cardBody>
        <v-row>
          <v-col cols="12">
            <AppInputWrapper id="rol-nombre" label="Nombre del rol *">
              <template #content>
                <v-text-field
                  v-model="nuevoForm.nombre"
                  placeholder="Ej. Jefe de Departamento"
                  aria-label="Nombre del rol"
                  :error-messages="errorNuevoNombre"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12">
            <AppInputWrapper id="rol-descripcion" label="Descripción">
              <template #content>
                <v-textarea
                  v-model="nuevoForm.descripcion"
                  rows="2"
                  placeholder="Qué puede ver o gestionar este rol"
                  aria-label="Descripción del rol"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12">
            <AppInputWrapper id="rol-permisos" label="Permisos iniciales">
              <template #content>
                <v-select
                  v-model="nuevoForm.permiso_ids"
                  :items="permisos"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Selecciona los permisos iniciales"
                  aria-label="Permisos iniciales"
                  multiple
                  chips
                  closable-chips
                />
              </template>
            </AppInputWrapper>
          </v-col>
        </v-row>
      </template>
    </AppFormDialog>
  </v-card>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { actualizarRol, crearRol, eliminarRol } from "@/modules/users/api/users";
import { usePermisos, useRoles } from "@/modules/users/composables/query/useRolesPermisos";
import type { IPermisoItem, IRolDetalle } from "@/modules/users/types/IUser";
import {
  apiMessagesResponsesErrorWarning,
  apiMessagesResponsesSuccess,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const queryClient = useQueryClient();
const { data: datosRoles } = useRoles();
const { data: datosPermisos } = usePermisos();

const roles = computed(() => datosRoles.value?.data ?? []);
const permisos = computed(() => datosPermisos.value?.data ?? []);

const rolSeleccionadoId = ref<number | null>(null);
const permisosSeleccionados = ref<number[]>([]);
const dialogoNuevo = ref(false);
const errorNuevoNombre = ref("");
const nuevoForm = reactive({
  nombre: "",
  descripcion: "",
  permiso_ids: [] as number[],
});

const rolSeleccionado = computed(() => roles.value.find((r) => r.id === rolSeleccionadoId.value) ?? null);

watch(
  roles,
  (lista) => {
    if (rolSeleccionadoId.value === null && lista.length > 0) {
      rolSeleccionadoId.value = lista[0].id;
    }
  },
  { immediate: true },
);

watch(
  rolSeleccionado,
  (rol) => {
    permisosSeleccionados.value = (rol?.permisos ?? []).map((p) => p.id);
  },
  { immediate: true },
);

const permisosOriginales = computed(() =>
  (rolSeleccionado.value?.permisos ?? []).map((p) => p.id).sort((a, b) => a - b),
);

const hayCambios = computed(() => {
  const actual = [...permisosSeleccionados.value].sort((a, b) => a - b);
  return JSON.stringify(actual) !== JSON.stringify(permisosOriginales.value);
});

const permisosPorModulo = computed<Record<string, IPermisoItem[]>>(() => {
  const grupos: Record<string, IPermisoItem[]> = {};
  for (const p of permisos.value) {
    if (!grupos[p.modulo]) grupos[p.modulo] = [];
    grupos[p.modulo].push(p);
  }
  return grupos;
});

const crearMutation = useMutation({
  mutationFn: crearRol,
  onSuccess: async (res) => {
    apiMessagesResponsesSuccess(res.message);
    await queryClient.invalidateQueries({ queryKey: ["roles"] });
    if (res.data?.id) rolSeleccionadoId.value = res.data.id;
  },
  onError: (e: AxiosError) => apiMessagesResponsesErrorWarning(e),
});

const actualizarMutation = useMutation({
  mutationFn: ({ id, permiso_ids }: { id: number; permiso_ids: number[] }) => actualizarRol(id, { permiso_ids }),
  onSuccess: async (res) => {
    apiMessagesResponsesSuccess(res.message);
    await queryClient.invalidateQueries({ queryKey: ["roles"] });
  },
  onError: (e: AxiosError) => apiMessagesResponsesErrorWarning(e),
});

const eliminarMutation = useMutation({
  mutationFn: eliminarRol,
  onSuccess: async (res) => {
    apiMessagesResponsesSuccess(res.message);
    rolSeleccionadoId.value = null;
    await queryClient.invalidateQueries({ queryKey: ["roles"] });
  },
  onError: (e: AxiosError) => apiMessagesResponsesErrorWarning(e),
});

const seleccionarRol = (rol: IRolDetalle) => {
  rolSeleccionadoId.value = rol.id;
};

const alternarPermiso = (id: number) => {
  const idx = permisosSeleccionados.value.indexOf(id);
  if (idx === -1) permisosSeleccionados.value.push(id);
  else permisosSeleccionados.value.splice(idx, 1);
};

const guardarPermisos = () => {
  if (!rolSeleccionado.value) return;
  actualizarMutation.mutate({
    id: rolSeleccionado.value.id,
    permiso_ids: [...permisosSeleccionados.value],
  });
};

const abrirNuevoRol = () => {
  errorNuevoNombre.value = "";
  nuevoForm.nombre = "";
  nuevoForm.descripcion = "";
  nuevoForm.permiso_ids = [];
  dialogoNuevo.value = true;
};

const guardarNuevoRol = async () => {
  if (nuevoForm.nombre.trim() === "") {
    errorNuevoNombre.value = "El nombre del rol es obligatorio";
    return;
  }
  errorNuevoNombre.value = "";
  try {
    await crearMutation.mutateAsync({
      nombre: nuevoForm.nombre.trim(),
      descripcion: nuevoForm.descripcion.trim() || null,
      permiso_ids: [...nuevoForm.permiso_ids],
    });
    dialogoNuevo.value = false;
  } catch {}
};

const borrarRol = (rol: IRolDetalle) => {
  eliminarMutation.mutate(rol.id);
};
</script>

<style scoped>
.borde {
  border-color: rgb(var(--v-theme-outlineVariant));
}
</style>
