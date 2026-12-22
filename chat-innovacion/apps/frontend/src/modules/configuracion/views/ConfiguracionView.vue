<template>
  <div>
    <h1 class="text-h5 text-onSurface mb-1">Configuración</h1>
    <p class="text-body-2 text-onSurfaceVariant mb-4">
      Define qué modelos existen en la plataforma y quién puede usarlos
    </p>

    <v-tabs v-model="pestana" color="primary" show-arrows class="mb-4">
      <v-tab v-if="puedeModelos" value="catalogo">
        <v-icon start>mdi-view-list-outline</v-icon>
        Modelos disponibles
      </v-tab>
      <v-tab v-if="puedeModelos" value="roles">
        <v-icon start>mdi-robot-happy-outline</v-icon>
        Modelos por rol
      </v-tab>
      <v-tab v-if="puedeModelos" value="permisos">
        <v-icon start>mdi-account-key-outline</v-icon>
        Permisos por usuario
      </v-tab>
      <v-tab v-if="puedeRoles" value="rbac">
        <v-icon start>mdi-shield-account-outline</v-icon>
        Roles y permisos
      </v-tab>
      <v-tab v-if="puedeAgentes" value="agentes">
        <v-icon start>mdi-robot-outline</v-icon>
        Agentes y comportamiento
      </v-tab>
      <v-tab v-if="puedeGrupos" value="grupos">
        <v-icon start>mdi-account-group-outline</v-icon>
        Grupos y agentes
      </v-tab>
      <v-tab v-if="puedeApariencia" value="apariencia">
        <v-icon start>mdi-palette-outline</v-icon>
        Identidad y login
      </v-tab>
    </v-tabs>

    <v-window v-model="pestana">
      <!-- ── Catálogo: qué modelos existen y cuáles están habilitados ── -->
      <v-window-item value="catalogo">
        <v-card variant="outlined" class="borde">
          <v-card-text>
            <div class="d-flex align-center flex-wrap ga-3 mb-4">
              <p class="text-body-2 text-onSurfaceVariant mb-0 flex-grow-1">
                Un modelo deshabilitado no aparece en el chat de nadie, ni siquiera de un administrador.
              </p>
              <v-btn
                color="primary"
                variant="tonal"
                :loading="sincronizar.isPending.value"
                @click="dialogoSincronizar = true"
              >
                <v-icon start>mdi-sync</v-icon>
                Sincronizar con el proxy
              </v-btn>
            </div>

            <v-alert v-if="sinCatalogo" type="info" variant="tonal" density="comfortable">
              Todavía no hay modelos en el catálogo. Usa «Sincronizar con el proxy» para traerlos.
            </v-alert>

            <div v-else class="overflow-x-auto">
              <v-data-table
                :headers="cabecerasCatalogo"
                :items="catalogo"
                :loading="cargandoCatalogo"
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
                    :disabled="updateModelo.isPending.value"
                    :aria-label="`Habilitar el modelo ${item.nombre}`"
                    @update:model-value="alternarModelo(item, $event)"
                  />
                </template>

                <template #[`item.ventana_contexto`]="{ item }">
                  <span v-if="item.ventana_contexto">{{ item.ventana_contexto.toLocaleString("es-SV") }}</span>
                  <span v-else class="text-onSurfaceVariant">—</span>
                </template>

                <template #[`item.clave_modelo`]="{ item }">
                  <code class="clave">{{ item.clave_modelo }}</code>
                </template>
              </v-data-table>
            </div>
          </v-card-text>
        </v-card>
      </v-window-item>

      <!-- ── Modelos por rol: la base que recibe todo usuario del rol ── -->
      <v-window-item value="roles">
        <v-card variant="outlined" class="borde">
          <v-card-text>
            <p class="text-body-2 text-onSurfaceVariant mb-4">
              Lo que marques aquí lo recibe <strong>todo</strong> usuario con ese rol, incluidas las cuentas que se
              registren después. Las excepciones por persona se añaden en «Permisos por usuario».
            </p>

            <v-btn-toggle
              v-model="rolElegido"
              color="primary"
              base-color="onSurfaceVariant"
              variant="outlined"
              divided
              mandatory
              class="mb-4 flex-wrap"
            >
              <v-btn v-for="rol in rolesCatalogo" :key="rol.codigo" :value="rol.codigo">
                {{ rol.nombre }}
              </v-btn>
            </v-btn-toggle>

            <v-alert v-if="esRolAdmin" type="info" variant="tonal" density="comfortable">
              Un administrador ya usa todos los modelos habilitados, así que esta lista no le añade nada.
            </v-alert>

            <v-alert v-else-if="sinHabilitados" type="warning" variant="tonal" density="comfortable">
              No hay ningún modelo habilitado. Habilítalos en «Modelos disponibles» antes de asignarlos.
            </v-alert>

            <template v-else>
              <div class="d-flex align-center flex-wrap ga-3 mb-2">
                <p class="text-body-2 text-onSurfaceVariant mb-0 flex-grow-1">
                  {{ seleccionadosRol.length }} de {{ modelosHabilitados.length }} modelos para este rol
                </p>
                <v-btn
                  color="primary"
                  :disabled="!hayCambiosRol"
                  :loading="asignarRol.isPending.value"
                  @click="guardarRol"
                >
                  Guardar cambios
                </v-btn>
              </div>

              <v-list density="compact">
                <v-list-item v-for="modelo in modelosHabilitados" :key="modelo.id">
                  <template #prepend>
                    <v-checkbox-btn
                      :model-value="seleccionadosRol.includes(modelo.id)"
                      color="primary"
                      :aria-label="`Dar el modelo ${modelo.nombre} a este rol`"
                      @update:model-value="alternarSeleccionRol(modelo.id)"
                    />
                  </template>
                  <v-list-item-title>{{ modelo.nombre }}</v-list-item-title>
                  <v-list-item-subtitle>
                    <code class="clave">{{ modelo.clave_modelo }}</code>
                  </v-list-item-subtitle>
                </v-list-item>
              </v-list>
            </template>
          </v-card-text>
        </v-card>
      </v-window-item>

      <!-- ── Permisos: excepciones por persona ── -->
      <v-window-item value="permisos">
        <v-row>
          <v-col cols="12" md="4">
            <v-card variant="outlined" class="borde h-100">
              <v-card-text>
                <v-text-field
                  v-model="busqueda"
                  placeholder="Buscar usuario…"
                  aria-label="Buscar usuario"
                  prepend-inner-icon="mdi-magnify"
                  density="compact"
                  hide-details
                  clearable
                  class="mb-3"
                />

                <v-list v-if="usuarios.length" density="compact" nav>
                  <v-list-item
                    v-for="usuario in usuarios"
                    :key="usuario.id"
                    :active="usuario.id === usuarioId"
                    :title="usuario.nombre"
                    :subtitle="usuario.email"
                    @click="seleccionarUsuario(usuario.id)"
                  />
                </v-list>

                <p v-else class="text-body-2 text-onSurfaceVariant text-center py-4 mb-0">No se encontraron usuarios</p>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="8">
            <v-card variant="outlined" class="borde h-100">
              <v-card-text>
                <div v-if="usuarioId === null" class="text-center py-8">
                  <v-icon size="48" color="primary">mdi-account-key-outline</v-icon>
                  <p class="text-body-1 text-onSurface mt-3 mb-0">Elige un usuario</p>
                  <p class="text-body-2 text-onSurfaceVariant">Para ver y cambiar los modelos que puede usar</p>
                </div>

                <template v-else>
                  <div class="d-flex align-center flex-wrap ga-3 mb-3">
                    <div class="flex-grow-1">
                      <p class="text-body-1 text-onSurface mb-0">{{ nombreUsuarioElegido }}</p>
                      <p class="text-body-2 text-onSurfaceVariant mb-0">
                        {{ seleccionados.length }} modelos añadidos, además de los que da su rol
                      </p>
                    </div>
                    <v-btn
                      color="primary"
                      :disabled="!hayCambios"
                      :loading="asignar.isPending.value"
                      @click="guardarAsignacion"
                    >
                      Guardar cambios
                    </v-btn>
                  </div>

                  <v-alert v-if="sinHabilitados" type="warning" variant="tonal" density="comfortable">
                    No hay ningún modelo habilitado. Habilítalos en «Modelos disponibles» antes de asignarlos.
                  </v-alert>

                  <template v-else>
                    <v-alert v-if="esAdminElegido" type="info" variant="tonal" density="comfortable" class="mb-3">
                      Este usuario es administrador: puede usar todos los modelos habilitados sin asignación explícita.
                    </v-alert>

                    <v-list density="compact">
                      <v-list-item v-for="modelo in modelosHabilitados" :key="modelo.id">
                        <template #prepend>
                          <v-checkbox-btn
                            :model-value="seleccionados.includes(modelo.id)"
                            color="primary"
                            :aria-label="`Permitir el modelo ${modelo.nombre}`"
                            @update:model-value="alternarSeleccion(modelo.id)"
                          />
                        </template>
                        <v-list-item-title>{{ modelo.nombre }}</v-list-item-title>
                        <v-list-item-subtitle>
                          <code class="clave">{{ modelo.clave_modelo }}</code>
                        </v-list-item-subtitle>
                      </v-list-item>
                    </v-list>
                  </template>
                </template>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>
      </v-window-item>

      <!-- ── Roles y permisos RBAC ── -->
      <v-window-item value="rbac">
        <ConfiguracionRolesTab />
      </v-window-item>

      <!-- ── Agentes y archivos de comportamiento (.md / .json) ── -->
      <v-window-item value="agentes">
        <ConfiguracionAgentesTab :modelos="modelosHabilitados" />
      </v-window-item>

      <!-- ── Grupos (Docentes, Estudiantes, etc.) y acceso a agentes ── -->
      <v-window-item value="grupos">
        <ConfiguracionGruposTab />
      </v-window-item>

      <!-- ── Identidad visual, logo, institución y textos del login ── -->
      <v-window-item value="apariencia">
        <ConfiguracionAparienciaTab />
      </v-window-item>
    </v-window>

    <AppDialog
      :show="dialogoSincronizar"
      title="Sincronizar con el proxy"
      question="Se traerán los modelos que expone el proxy institucional. ¿Quieres habilitarlos de una vez para que puedan usarse?"
      confirm-text="Traer y habilitar"
      show-confirm-button
      :loading-confirm-btn="sincronizar.isPending.value"
      @close-dialog="dialogoSincronizar = false"
      @confirm-action="ejecutarSincronizacion"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import useUsers from "@/modules/users/composables/query/useUsers";
import useCatalogoModelos from "@/modules/configuracion/composables/query/useCatalogoModelos";
import useModelosDeUsuario from "@/modules/configuracion/composables/query/useModelosDeUsuario";
import useUpdateModelo from "@/modules/configuracion/composables/mutation/useUpdateModelo";
import useSincronizarModelos from "@/modules/configuracion/composables/mutation/useSincronizarModelos";
import useAsignarModelos from "@/modules/configuracion/composables/mutation/useAsignarModelos";
import useModelosDeRol from "@/modules/configuracion/composables/query/useModelosDeRol";
import useAsignarModelosARol from "@/modules/configuracion/composables/mutation/useAsignarModelosARol";
import ConfiguracionAgentesTab from "@/modules/configuracion/components/ConfiguracionAgentesTab.vue";
import ConfiguracionGruposTab from "@/modules/configuracion/components/ConfiguracionGruposTab.vue";
import ConfiguracionRolesTab from "@/modules/configuracion/components/ConfiguracionRolesTab.vue";
import ConfiguracionAparienciaTab from "@/modules/configuracion/components/ConfiguracionAparienciaTab.vue";
import { useRoles } from "@/modules/users/composables/query/useRolesPermisos";
import { useAuthStore } from "@/stores/auth";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";

defineOptions({ name: "ConfiguracionView" });

const authStore = useAuthStore();
const esAdmin = computed(
  () => authStore.userInfo?.rol === "ADMIN" || (authStore.userInfo?.roles ?? []).includes("ADMIN"),
);
const tienePermiso = (codigo: string) => esAdmin.value || authStore.hasPermission(codigo);
const puedeModelos = computed(() => tienePermiso("modelos.gestionar"));
const puedeRoles = computed(() => tienePermiso("roles.gestionar"));
const puedeAgentes = computed(() => tienePermiso("agentes.gestionar"));
const puedeGrupos = computed(() => tienePermiso("grupos.gestionar"));
const puedeApariencia = computed(() => tienePermiso("apariencia.gestionar"));

const pestanaInicial = () => {
  if (puedeModelos.value) return "catalogo";
  if (puedeRoles.value) return "rbac";
  if (puedeAgentes.value) return "agentes";
  if (puedeGrupos.value) return "grupos";
  if (puedeApariencia.value) return "apariencia";
  return "catalogo";
};

const pestana = ref(pestanaInicial());
const rolElegido = ref("DOCENTE");
const { data: datosRoles } = useRoles();
const rolesCatalogo = computed(() => {
  const activos = (datosRoles.value?.data ?? []).filter((r) => r.activo);
  if (activos.length > 0) return activos;
  return [
    { id: 0, codigo: "USUARIO", nombre: "Usuario" },
    { id: 1, codigo: "ADMIN", nombre: "Administrador" },
  ];
});

watch(
  rolesCatalogo,
  (lista) => {
    if (lista.length > 0 && !lista.some((r) => r.codigo === rolElegido.value)) {
      rolElegido.value = lista[0].codigo;
    }
  },
  { immediate: true },
);
const seleccionadosRol = ref<number[]>([]);
const dialogoSincronizar = ref(false);
const usuarioId = ref<number | null>(null);
const busqueda = ref("");
const seleccionados = ref<number[]>([]);

const cabecerasCatalogo = [
  { title: "Habilitado", key: "activo", sortable: false, width: 120 },
  { title: "Nombre", key: "nombre" },
  { title: "Clave en el proxy", key: "clave_modelo" },
  { title: "Ventana (tokens)", key: "ventana_contexto", align: "end" as const },
];

const paramsUsuarios = computed(() => ({ page: 1, per_page: 100, search: busqueda.value ?? "" }));
const { data: datosUsuarios } = useUsers(paramsUsuarios);
const { data: datosCatalogo, isFetching: cargandoCatalogo } = useCatalogoModelos();
const { data: datosAsignados } = useModelosDeUsuario(usuarioId);
const { data: datosModelosRol } = useModelosDeRol(rolElegido);

const updateModelo = useUpdateModelo();
const sincronizar = useSincronizarModelos();
const asignar = useAsignarModelos();
const asignarRol = useAsignarModelosARol();

const usuarios = computed(() => datosUsuarios.value?.data ?? []);
const catalogo = computed(() => datosCatalogo.value?.data ?? []);

/** Solo se pueden asignar modelos habilitados: asignar uno apagado no sirve de nada */
const modelosHabilitados = computed(() => catalogo.value.filter((m) => m.activo));

const sinCatalogo = computed(() => !cargandoCatalogo.value && catalogo.value.length === 0);
const sinHabilitados = computed(() => modelosHabilitados.value.length === 0);

const esRolAdmin = computed(() => rolElegido.value === "ADMIN");

const modelosOriginalesRol = computed<number[]>(() =>
  (datosModelosRol.value?.data ?? []).map((m: IModeloIa) => m.id).sort((a, b) => a - b),
);

const hayCambiosRol = computed(() => {
  const actual = [...seleccionadosRol.value].sort((a, b) => a - b);
  return JSON.stringify(actual) !== JSON.stringify(modelosOriginalesRol.value);
});

watch(modelosOriginalesRol, (ids) => {
  seleccionadosRol.value = [...ids];
});

const alternarSeleccionRol = (modeloId: number) => {
  const i = seleccionadosRol.value.indexOf(modeloId);
  if (i === -1) seleccionadosRol.value.push(modeloId);
  else seleccionadosRol.value.splice(i, 1);
};

const guardarRol = () => {
  asignarRol.mutate({ rol: rolElegido.value, modeloIds: [...seleccionadosRol.value] });
};

const usuarioElegido = computed(() => usuarios.value.find((u) => u.id === usuarioId.value));
const nombreUsuarioElegido = computed(() => usuarioElegido.value?.nombre ?? "");
const esAdminElegido = computed(() => usuarioElegido.value?.rol === "ADMIN");

/** Lo que el backend tiene guardado, para saber si hay cambios sin guardar */
const asignadosOriginales = computed<number[]>(() =>
  (datosAsignados.value?.data ?? []).map((m: IModeloIa) => m.id).sort((a, b) => a - b),
);

const hayCambios = computed(() => {
  const actual = [...seleccionados.value].sort((a, b) => a - b);
  return JSON.stringify(actual) !== JSON.stringify(asignadosOriginales.value);
});

// Al cambiar de usuario (o al llegar sus datos) se parte de lo que hay guardado
watch(asignadosOriginales, (ids) => {
  seleccionados.value = [...ids];
});

const seleccionarUsuario = (id: number) => {
  usuarioId.value = id;
  seleccionados.value = [];
};

const alternarSeleccion = (modeloId: number) => {
  const i = seleccionados.value.indexOf(modeloId);
  if (i === -1) seleccionados.value.push(modeloId);
  else seleccionados.value.splice(i, 1);
};

const alternarModelo = (modelo: IModeloIa, activo: boolean | null) => {
  updateModelo.mutate({ id: modelo.id, activo: activo === true });
};

const guardarAsignacion = () => {
  if (usuarioId.value === null) return;
  asignar.mutate({ usuarioId: usuarioId.value, modeloIds: [...seleccionados.value] });
};

const ejecutarSincronizacion = async () => {
  await sincronizar.mutateAsync(true);
  dialogoSincronizar.value = false;
};
</script>

<style scoped>
.borde {
  border-color: rgb(var(--v-theme-outlineVariant));
}

.clave {
  font-size: 0.8125rem;
  background-color: rgb(var(--v-theme-surfaceVariant));
  color: rgb(var(--v-theme-onSurfaceVariant));
  padding: 2px 6px;
  border-radius: 4px;
}
</style>
