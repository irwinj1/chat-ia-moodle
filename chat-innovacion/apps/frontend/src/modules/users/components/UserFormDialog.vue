<template>
  <AppFormDialog
    :show="modelValue"
    :title="isEditing ? 'Editar Usuario' : 'Nuevo Usuario'"
    :is-loading="isSubmitting"
    confirm-text="Guardar"
    deny-text="Cancelar"
    @confirm-action="submitForm"
    @close-dialog="closeDialog"
  >
    <template #cardBody>
      <v-form @submit.prevent="submitForm">
        <v-row>
          <v-col cols="12">
            <AppInputWrapper id="nombre" label="Nombre">
              <template #content>
                <v-text-field
                  v-model="form.nombre"
                  placeholder="Nombre completo"
                  aria-label="Nombre"
                  :error-messages="getErrorMessages(v$.nombre)"
                  @blur="v$.nombre.$touch()"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12">
            <AppInputWrapper id="email" label="Email">
              <template #content>
                <v-text-field
                  v-model="form.email"
                  type="email"
                  placeholder="correo@institucion.edu"
                  aria-label="Email"
                  :error-messages="getErrorMessages(v$.email)"
                  @blur="v$.email.$touch()"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12">
            <AppInputWrapper id="roles" label="Rol(es)">
              <template #content>
                <v-select
                  v-model="form.rol_ids"
                  :items="rolesDisponibles"
                  item-title="nombre"
                  item-value="id"
                  placeholder="Selecciona uno o varios roles"
                  aria-label="Roles"
                  multiple
                  chips
                  closable-chips
                  :hint="hintRol"
                  persistent-hint
                  :disabled="esMiPropioUsuario"
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12">
            <AppInputWrapper id="permisos-directos" label="Permisos adicionales directos (opcional)">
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
                  hint="Se suman a los permisos heredados de los roles seleccionados"
                  persistent-hint
                  :disabled="esMiPropioUsuario"
                >
                  <template #item="{ props: itemProps, item }">
                    <v-list-item v-bind="itemProps" :subtitle="item.codigo" />
                  </template>
                </v-select>
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" sm="6">
            <AppInputWrapper id="activo" label="Estado">
              <template #content>
                <v-switch
                  v-model="form.activo"
                  color="primary"
                  :label="form.activo ? 'Cuenta activa' : 'Cuenta desactivada'"
                  :disabled="esMiPropioUsuario"
                  hide-details
                />
              </template>
            </AppInputWrapper>
          </v-col>
          <v-col cols="12" v-if="!isEditing">
            <AppInputWrapper id="password" label="Contraseña">
              <template #content>
                <v-text-field
                  v-model="form.password"
                  type="password"
                  placeholder="Mínimo 6 caracteres"
                  aria-label="Contraseña"
                  :error-messages="getErrorMessages(v$.password)"
                  @blur="v$.password.$touch()"
                />
              </template>
            </AppInputWrapper>
          </v-col>
        </v-row>
      </v-form>
    </template>
  </AppFormDialog>
</template>

<script setup lang="ts">
import { reactive, computed, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { required, email as emailValidator, minLength } from "@vuelidate/validators";

import { useValidationMessages } from "@/shared/composables/useValidationMessages";
import { useAuthStore } from "@/stores/auth";
import type { IUser } from "@/modules/users/types/IUser";
import useAddUser from "@/modules/users/composables/mutation/useAddUser";
import useUpdateUser from "@/modules/users/composables/mutation/useUpdateUser";
import { usePermisos, useRoles } from "@/modules/users/composables/query/useRolesPermisos";

const props = defineProps<{
  modelValue: boolean;
  user: IUser | null;
}>();

const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  saved: [];
}>();

const authStore = useAuthStore();
const { mutateAsync: addUserMutation, isPending: isAdding } = useAddUser();
const { mutateAsync: updateUserMutation, isPending: isUpdating } = useUpdateUser();
const { data: datosRoles } = useRoles();
const { data: datosPermisos } = usePermisos();

const { getErrorMessages } = useValidationMessages({
  required: "Este campo es requerido",
  email: "Debe ser un correo válido",
  minLength: "La contraseña debe tener al menos 6 caracteres",
});

const esAdminActual = computed(
  () => authStore.userInfo?.rol === "ADMIN" || (authStore.userInfo?.roles ?? []).includes("ADMIN"),
);

const rolesDisponibles = computed(() =>
  (datosRoles.value?.data ?? []).filter((r) => r.activo && (esAdminActual.value || r.codigo !== "ADMIN")),
);

const permisosDisponibles = computed(() =>
  (datosPermisos.value?.data ?? []).filter(
    (p) => esAdminActual.value || !["roles.gestionar", "usuarios.aprobar"].includes(p.codigo),
  ),
);

const form = reactive({
  nombre: "",
  email: "",
  password: "",
  rol_ids: [] as number[],
  permiso_ids: [] as number[],
  activo: true,
});

const isEditing = computed(() => !!props.user);
const isSubmitting = computed(() => isAdding.value || isUpdating.value);

const esMiPropioUsuario = computed(() => isEditing.value && props.user?.id === authStore.userInfo?.id_usuario);

const hintRol = computed(() =>
  esMiPropioUsuario.value
    ? "No puedes cambiar tus propios roles"
    : "Puedes combinar múltiples roles (ej. Docente + Coordinador de Carrera)",
);

const rules = computed(() => ({
  nombre: { required },
  email: { required, emailValidator },
  password: isEditing.value ? {} : { required, minLength: minLength(6) },
}));

const v$ = useVuelidate(rules, form);

watch(
  () => props.modelValue,
  (newVal) => {
    if (!newVal) return;

    if (props.user) {
      form.nombre = props.user.nombre;
      form.email = props.user.email;
      form.password = "";
      form.activo = props.user.activo;
      form.rol_ids = (props.user.roles ?? []).map((r) => r.id);
      form.permiso_ids = (props.user.permisos_directos ?? []).map((p) => p.id);
    } else {
      const defecto = rolesDisponibles.value.find((r) => r.codigo === "USUARIO") ?? rolesDisponibles.value[0];
      form.nombre = "";
      form.email = "";
      form.password = "";
      form.activo = true;
      form.rol_ids = defecto ? [defecto.id] : [];
      form.permiso_ids = [];
    }
    v$.value.$reset();
  },
);

const closeDialog = () => {
  emit("update:modelValue", false);
};

const submitForm = async () => {
  const isFormValid = await v$.value.$validate();
  if (!isFormValid) return;

  const formData = new FormData();
  formData.append("nombre", form.nombre);
  formData.append("email", form.email);
  if (form.password) {
    formData.append("password", form.password);
  }

  if (!esMiPropioUsuario.value) {
    formData.append("activo", form.activo ? "1" : "0");
    form.rol_ids.forEach((id) => formData.append("rol_ids[]", String(id)));
    form.permiso_ids.forEach((id) => formData.append("permiso_ids[]", String(id)));
  }

  try {
    if (isEditing.value && props.user) {
      await updateUserMutation({ id: props.user.id, params: formData });
    } else {
      await addUserMutation(formData);
    }
    emit("saved");
    closeDialog();
  } catch {}
};
</script>
