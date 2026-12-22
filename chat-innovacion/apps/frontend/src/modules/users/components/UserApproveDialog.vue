<template>
  <AppFormDialog
    :show="modelValue"
    title="Aprobar solicitud de registro"
    :is-loading="aprobarMutation.isPending.value"
    confirm-text="Aprobar y activar cuenta"
    deny-text="Cancelar"
    @confirm-action="confirmarAprobacion"
    @close-dialog="cerrar"
  >
    <template #cardBody>
      <div v-if="user" class="pa-1">
        <v-alert type="info" variant="tonal" density="comfortable" class="mb-4">
          <strong>{{ user.nombre }}</strong> ({{ user.email }}) recibirá un correo electrónico confirmando que su
          cuenta fue activada en cuanto guardes la aprobación.
        </v-alert>

        <v-row>
          <v-col cols="12">
            <AppInputWrapper id="aprobar-roles" label="Rol(es) asignados *">
              <template #content>
                <v-select
                  v-model="form.rol_ids"
                  :items="rolesDisponibles"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Selecciona uno o varios roles"
                  aria-label="Roles asignados"
                  multiple
                  chips
                  closable-chips
                  density="comfortable"
                  :error-messages="errorRoles"
                  hint="Puedes asignar uno o varios roles (ej. Docente, Estudiante, Coordinador de Carrera)"
                  persistent-hint
                />
              </template>
            </AppInputWrapper>
          </v-col>

          <v-col cols="12">
            <AppInputWrapper id="aprobar-permisos" label="Permisos adicionales directos (opcional)">
              <template #content>
                <v-select
                  v-model="form.permiso_ids"
                  :items="permisosDisponibles"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Sin permisos adicionales"
                  aria-label="Permisos adicionales directos"
                  multiple
                  chips
                  closable-chips
                  density="comfortable"
                  hint="Permisos extra que se suman a los que ya otorga cada rol"
                  persistent-hint
                >
                  <template #item="{ props: itemProps, item }">
                    <v-list-item v-bind="itemProps" :subtitle="item.codigo" />
                  </template>
                </v-select>
              </template>
            </AppInputWrapper>
          </v-col>

          <v-col cols="12" md="6">
            <AppInputWrapper id="aprobar-modelos" label="Modelos de IA adicionales (opcional)">
              <template #content>
                <v-select
                  v-model="form.modelo_ids"
                  :items="modelosActivos"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Solo modelos del rol"
                  aria-label="Modelos de IA adicionales"
                  multiple
                  chips
                  closable-chips
                  density="comfortable"
                  hint="Se suman a los modelos asignados a sus roles"
                  persistent-hint
                />
              </template>
            </AppInputWrapper>
          </v-col>

          <v-col cols="12" md="6">
            <AppInputWrapper id="aprobar-grupos" label="Grupos de agentes (opcional)">
              <template #content>
                <v-select
                  v-model="form.grupo_ids"
                  :items="gruposActivos"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Sin grupos específicos"
                  aria-label="Grupos de agentes"
                  multiple
                  chips
                  closable-chips
                  density="comfortable"
                  hint="Segmenta qué agentes educativos verá el usuario"
                  persistent-hint
                />
              </template>
            </AppInputWrapper>
          </v-col>

          <v-col cols="12" v-if="puedeAsignarVirtualKey">
            <AppInputWrapper id="aprobar-vk" label="LiteLLM Virtual Key personal (opcional)">
              <template #content>
                <v-text-field
                  v-model="form.virtual_key"
                  type="password"
                  density="comfortable"
                  placeholder="sk-..."
                  aria-label="LiteLLM Virtual Key personal"
                  hint="Se guarda cifrada y nunca vuelve a mostrarse"
                  persistent-hint
                />
              </template>
            </AppInputWrapper>
          </v-col>
        </v-row>
      </div>
    </template>
  </AppFormDialog>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useQuery } from "@tanstack/vue-query";
import { useAuthStore } from "@/stores/auth";
import { usePermisos, useRoles } from "@/modules/users/composables/query/useRolesPermisos";
import { useAprobarSolicitud } from "@/modules/users/composables/mutation/useSolicitudesUsuario";
import { fetchCatalogoModelos } from "@/modules/configuracion/api/configuracion";
import { fetchGrupos } from "@/modules/configuracion/api/configuracionAgentes";
import type { IUser } from "@/modules/users/types/IUser";

const props = defineProps<{
  modelValue: boolean;
  user: IUser | null;
}>();

const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  approved: [];
}>();

const authStore = useAuthStore();
const aprobarMutation = useAprobarSolicitud();

const { data: datosRoles } = useRoles();
const { data: datosPermisos } = usePermisos();
const { data: datosModelos } = useQuery({
  queryKey: ["modelos-catalogo"],
  queryFn: fetchCatalogoModelos,
  staleTime: 10000,
});
const { data: datosGrupos } = useQuery({
  queryKey: ["grupos-catalogo"],
  queryFn: fetchGrupos,
  staleTime: 10000,
});

const esAdmin = computed(
  () => authStore.userInfo?.rol === "ADMIN" || (authStore.userInfo?.roles ?? []).includes("ADMIN"),
);

const puedeAsignarVirtualKey = computed(
  () => esAdmin.value || authStore.hasPermission("usuarios.virtual_key"),
);

const rolesDisponibles = computed(() =>
  (datosRoles.value?.data ?? []).filter((r) => r.activo && (esAdmin.value || r.codigo !== "ADMIN")),
);

const permisosDisponibles = computed(() =>
  (datosPermisos.value?.data ?? []).filter(
    (p) => esAdmin.value || !["roles.gestionar", "usuarios.aprobar"].includes(p.codigo),
  ),
);

const modelosActivos = computed(() => (datosModelos.value?.data ?? []).filter((m) => m.activo));
const gruposActivos = computed(() => (datosGrupos.value ?? []).filter((g) => g.activo));

const form = reactive({
  rol_ids: [] as number[],
  permiso_ids: [] as number[],
  modelo_ids: [] as number[],
  grupo_ids: [] as number[],
  virtual_key: "",
});

const errorRoles = ref("");

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return;
    errorRoles.value = "";
    const rolDocente = rolesDisponibles.value.find((r) => r.codigo === "DOCENTE");
    const rolUsuario = rolesDisponibles.value.find((r) => r.codigo === "USUARIO");
    const predeterminado = rolDocente ?? rolUsuario ?? rolesDisponibles.value[0];

    form.rol_ids = predeterminado ? [predeterminado.id] : [];
    form.permiso_ids = [];
    form.modelo_ids = [];
    form.grupo_ids = [];
    form.virtual_key = "";
  },
);

const cerrar = () => {
  emit("update:modelValue", false);
};

const confirmarAprobacion = async () => {
  if (!props.user) return;
  if (form.rol_ids.length === 0) {
    errorRoles.value = "Selecciona al menos un rol";
    return;
  }
  errorRoles.value = "";

  try {
    await aprobarMutation.mutateAsync({
      id: props.user.id,
      payload: {
        rol_ids: [...form.rol_ids],
        permiso_ids: [...form.permiso_ids],
        modelo_ids: [...form.modelo_ids],
        grupo_ids: [...form.grupo_ids],
        ...(form.virtual_key.trim() !== "" ? { virtual_key: form.virtual_key.trim() } : {}),
      },
    });
    emit("approved");
    cerrar();
  } catch {}
};
</script>
