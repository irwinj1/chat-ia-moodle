<template>
  <div class="pa-2 pa-sm-4">
    <div class="d-flex justify-space-between align-center flex-wrap ga-3 mb-5">
      <div>
        <h1 class="text-h5 text-sm-h4 font-weight-bold text-primary mb-1">Usuarios y solicitudes</h1>
        <p class="text-body-2 text-onSurfaceVariant mb-0">
          Administra el directorio de usuarios, revisa registros pendientes y asigna roles o permisos.
        </p>
      </div>
      <v-btn
        v-if="puedeCrear"
        size="large"
        color="primary"
        prepend-icon="mdi-plus"
        @click="openCreateDialog"
      >
        Nuevo Usuario
      </v-btn>
    </div>

    <v-tabs v-model="filtroEstado" color="primary" show-arrows class="mb-4">
      <v-tab value="">Todos</v-tab>
      <v-tab value="pendiente">
        Pendientes de aprobación
        <v-chip
          v-if="pendientesCount > 0"
          color="warning"
          size="x-small"
          variant="flat"
          class="ml-2"
        >
          {{ pendientesCount }}
        </v-chip>
      </v-tab>
      <v-tab value="aprobado">Aprobados</v-tab>
      <v-tab value="rechazado">Rechazados</v-tab>
    </v-tabs>

    <!-- Search Input -->
    <v-row class="mb-4">
      <v-col cols="12" sm="6" md="4">
        <AppInputWrapper id="search" label="Buscar usuarios">
          <template #content>
            <v-text-field
              v-model="search"
              placeholder="Nombre o correo electrónico…"
              aria-label="Buscar usuarios"
              prepend-inner-icon="mdi-magnify"
              hide-details
              clearable
              @update:model-value="onSearch"
            />
          </template>
        </AppInputWrapper>
      </v-col>
    </v-row>

    <!-- Users Table -->
    <v-card variant="elevated">
      <AppDataTable
        table-id="users-table"
        :headers="headers"
        :items="usersData?.data || []"
        :loading="isLoading"
        :has-pagination="true"
        :total-rows="usersData?.total || 0"
        :per-page="queryParams.per_page"
        :page="queryParams.page"
        @update-page="handlePageChange"
      >
        <template #[`item.roles`]="{ item }">
          <div class="d-flex flex-wrap ga-1">
            <v-chip
              v-for="r in item.roles ?? []"
              :key="r.id"
              :color="r.codigo === 'ADMIN' ? 'primary' : 'primarySoft'"
              size="small"
              variant="tonal"
            >
              {{ r.nombre }}
            </v-chip>
            <v-chip v-if="!item.roles?.length" size="small" variant="tonal">
              {{ item.rol === "ADMIN" ? "Administrador" : "Sin rol asignado" }}
            </v-chip>
            <v-chip
              v-if="(item.permisos_directos?.length ?? 0) > 0"
              color="info"
              size="x-small"
              variant="outlined"
            >
              +{{ item.permisos_directos?.length }} permiso(s)
            </v-chip>
          </div>
        </template>

        <template #[`item.estado_registro`]="{ item }">
          <div class="d-flex align-center flex-wrap ga-1">
            <v-chip :color="colorEstado(item)" size="small" variant="tonal">
              {{ etiquetaEstado(item) }}
            </v-chip>
          </div>
        </template>

        <template #[`item.acciones`]="{ item }">
          <div class="d-flex justify-end ga-1">
            <template v-if="item.estado_registro === 'pendiente' && puedeAprobar">
              <v-btn
                color="success"
                size="small"
                variant="tonal"
                prepend-icon="mdi-check-circle-outline"
                @click="openApproveDialog(item)"
              >
                Aprobar
              </v-btn>
              <v-btn
                color="error"
                size="small"
                variant="text"
                icon="mdi-close-circle-outline"
                aria-label="Rechazar solicitud"
                @click="openRejectDialog(item)"
              />
            </template>

            <v-btn
              v-if="puedeEditar"
              icon="mdi-pencil"
              size="small"
              color="primary"
              variant="text"
              aria-label="Editar usuario"
              @click="openEditDialog(item)"
            />
            <v-btn
              v-if="puedeEliminar"
              icon="mdi-delete"
              size="small"
              color="error"
              variant="text"
              aria-label="Eliminar usuario"
              @click="openDeleteDialog(item)"
            />
          </div>
        </template>
      </AppDataTable>
    </v-card>

    <UserFormDialog v-model="isFormDialogOpen" :user="userToEdit" />
    <UserDeleteDialog v-model="isDeleteDialogOpen" :user="userToDelete" />
    <UserApproveDialog v-model="isApproveDialogOpen" :user="userToReview" />
    <UserRejectDialog v-model="isRejectDialogOpen" :user="userToReview" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import type { Header } from "@/shared/types/ITableComponent";
import type { EstadoRegistro, IUser } from "@/modules/users/types/IUser";
import useUsers, { type UsersQueryParams } from "@/modules/users/composables/query/useUsers";
import { useAuthStore } from "@/stores/auth";
import UserFormDialog from "@/modules/users/components/UserFormDialog.vue";
import UserDeleteDialog from "@/modules/users/components/UserDeleteDialog.vue";
import UserApproveDialog from "@/modules/users/components/UserApproveDialog.vue";
import UserRejectDialog from "@/modules/users/components/UserRejectDialog.vue";

const route = useRoute();
const authStore = useAuthStore();

const esAdmin = computed(
  () => authStore.userInfo?.rol === "ADMIN" || (authStore.userInfo?.roles ?? []).includes("ADMIN"),
);
const tienePermiso = (codigo: string) => esAdmin.value || authStore.hasPermission(codigo);

const puedeCrear = computed(() => tienePermiso("usuarios.crear"));
const puedeEditar = computed(() => tienePermiso("usuarios.editar"));
const puedeEliminar = computed(() => tienePermiso("usuarios.eliminar"));
const puedeAprobar = computed(() => tienePermiso("usuarios.aprobar"));

const estadoInicial = (): EstadoRegistro | "" => {
  const q = route.query.estado;
  if (q === "pendiente" || q === "aprobado" || q === "rechazado") return q;
  return "";
};

const filtroEstado = ref<EstadoRegistro | "">(estadoInicial());

const queryParams = ref<UsersQueryParams>({
  page: 1,
  per_page: 10,
  search: "",
  estado_registro: filtroEstado.value,
});

const paramsPendientes = ref<UsersQueryParams>({
  page: 1,
  per_page: 1,
  search: "",
  estado_registro: "pendiente",
});

const { data: usersData, isLoading } = useUsers(queryParams);
const { data: pendientesData } = useUsers(paramsPendientes);

const pendientesCount = computed(() => pendientesData.value?.total ?? 0);

watch(filtroEstado, (valor) => {
  queryParams.value.estado_registro = valor;
  queryParams.value.page = 1;
});

watch(
  () => route.query.estado,
  (q) => {
    if (q === "pendiente" || q === "aprobado" || q === "rechazado") {
      filtroEstado.value = q;
    }
  },
);

const headers = computed<Header[]>(() => {
  const base: Header[] = [
    { title: "ID", key: "id" },
    { title: "Nombre", key: "nombre" },
    { title: "Email", key: "email" },
    { title: "Roles y permisos", key: "roles", sortable: false },
    { title: "Estado", key: "estado_registro" },
  ];

  if (puedeAprobar.value || puedeEditar.value || puedeEliminar.value) {
    base.push({ title: "Acciones", key: "acciones", sortable: false, align: "end" });
  }

  return base;
});

const search = ref("");
const isFormDialogOpen = ref(false);
const userToEdit = ref<IUser | null>(null);
const isDeleteDialogOpen = ref(false);
const userToDelete = ref<IUser | null>(null);
const isApproveDialogOpen = ref(false);
const isRejectDialogOpen = ref(false);
const userToReview = ref<IUser | null>(null);

let timeoutId: ReturnType<typeof setTimeout> | null = null;

const onSearch = (value: string | null) => {
  if (timeoutId) clearTimeout(timeoutId);
  timeoutId = setTimeout(() => {
    queryParams.value.search = value || "";
    queryParams.value.page = 1;
  }, 400);
};

const handlePageChange = ({ currentPage, perPage }: { currentPage: number; perPage: number }) => {
  queryParams.value.page = currentPage;
  queryParams.value.per_page = perPage;
};

const openCreateDialog = () => {
  userToEdit.value = null;
  isFormDialogOpen.value = true;
};

const openEditDialog = (item: IUser) => {
  userToEdit.value = item;
  isFormDialogOpen.value = true;
};

const openDeleteDialog = (item: IUser) => {
  userToDelete.value = item;
  isDeleteDialogOpen.value = true;
};

const openApproveDialog = (item: IUser) => {
  userToReview.value = item;
  isApproveDialogOpen.value = true;
};

const openRejectDialog = (item: IUser) => {
  userToReview.value = item;
  isRejectDialogOpen.value = true;
};

const etiquetaEstado = (item: IUser) => {
  if (item.estado_registro === "pendiente") return "Pendiente";
  if (item.estado_registro === "rechazado") return "Rechazada";
  return item.activo ? "Activa" : "Desactivada";
};

const colorEstado = (item: IUser) => {
  if (item.estado_registro === "pendiente") return "warning";
  if (item.estado_registro === "rechazado") return "error";
  return item.activo ? "success" : "default";
};
</script>
