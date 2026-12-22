<template>
  <div class="pa-2 pa-sm-4">
    <div class="d-flex justify-space-between align-center flex-wrap ga-3 mb-6">
      <div>
        <h1 class="text-headline-medium font-weight-bold text-primary mb-1">Panel de control</h1>
        <p class="text-body-2 text-onSurfaceVariant mb-0">
          Estado operativo de la plataforma, solicitudes de registro, uso de modelos y actividad reciente.
        </p>
      </div>
      <div class="d-flex ga-2 flex-wrap">
        <v-btn
          variant="tonal"
          color="primary"
          prepend-icon="mdi-refresh"
          :loading="isFetching"
          @click="() => refetch()"
        >
          Actualizar
        </v-btn>
        <v-btn
          v-if="puedeVerUsuarios && (kpis?.solicitudes_pendientes ?? 0) > 0"
          color="warning"
          prepend-icon="mdi-account-clock-outline"
          :to="{ name: 'usuarios', query: { estado: 'pendiente' } }"
        >
          Revisar solicitudes ({{ kpis?.solicitudes_pendientes }})
        </v-btn>
      </div>
    </div>

    <v-alert v-if="isError" type="warning" variant="tonal" class="mb-6">
      No se pudieron cargar las métricas del panel. Intenta actualizar en unos segundos.
    </v-alert>

    <!-- KPIs principales -->
    <v-row class="mb-4">
      <v-col cols="12" sm="6" lg="3">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-text class="d-flex align-center justify-space-between">
            <div>
              <p class="text-caption text-onSurfaceVariant mb-1">Solicitudes pendientes</p>
              <p class="text-h4 font-weight-bold mb-1" :class="(kpis?.solicitudes_pendientes ?? 0) > 0 ? 'text-warning' : 'text-onSurface'">
                {{ formatoNumero(kpis?.solicitudes_pendientes) }}
              </p>
              <p class="text-caption text-onSurfaceVariant mb-0">
                {{ formatoNumero(kpis?.usuarios_activos) }} usuarios activos
              </p>
            </div>
            <v-avatar :color="(kpis?.solicitudes_pendientes ?? 0) > 0 ? 'warning' : 'primary'" variant="tonal" size="48">
              <v-icon>mdi-account-clock-outline</v-icon>
            </v-avatar>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" sm="6" lg="3">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-text class="d-flex align-center justify-space-between">
            <div>
              <p class="text-caption text-onSurfaceVariant mb-1">Conversaciones (7 días)</p>
              <p class="text-h4 font-weight-bold text-onSurface mb-1">
                {{ formatoNumero(kpis?.conversaciones_7d) }}
              </p>
              <p class="text-caption text-onSurfaceVariant mb-0">
                {{ formatoNumero(kpis?.conversaciones_total) }} totales · {{ formatoNumero(kpis?.mensajes_hoy) }} msgs hoy
              </p>
            </div>
            <v-avatar color="primary" variant="tonal" size="48">
              <v-icon>mdi-forum-outline</v-icon>
            </v-avatar>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" sm="6" lg="3">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-text class="d-flex align-center justify-space-between">
            <div>
              <p class="text-caption text-onSurfaceVariant mb-1">Tokens consumidos (hoy)</p>
              <p class="text-h4 font-weight-bold text-onSurface mb-1">
                {{ formatoNumero(kpis?.tokens_hoy) }}
              </p>
              <p class="text-caption text-onSurfaceVariant mb-0">
                {{ formatoNumero(kpis?.tokens_7d) }} en los últimos 7 días
              </p>
            </div>
            <v-avatar color="info" variant="tonal" size="48">
              <v-icon>mdi-chart-bar</v-icon>
            </v-avatar>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" sm="6" lg="3">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-text class="d-flex align-center justify-space-between">
            <div>
              <p class="text-caption text-onSurfaceVariant mb-1">Modelos y agentes activos</p>
              <p class="text-h4 font-weight-bold text-onSurface mb-1">
                {{ formatoNumero(kpis?.modelos_activos) }} / {{ formatoNumero(kpis?.modelos_total) }}
              </p>
              <p class="text-caption text-onSurfaceVariant mb-0">
                {{ formatoNumero(kpis?.agentes_activos) }} agentes · {{ formatoNumero(kpis?.ejecuciones_agente_hoy) }} ejecuciones hoy
              </p>
            </div>
            <v-avatar color="success" variant="tonal" size="48">
              <v-icon>mdi-robot-outline</v-icon>
            </v-avatar>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <v-row class="mb-4">
      <!-- Cola de solicitudes pendientes -->
      <v-col cols="12" lg="7">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-title class="d-flex align-center justify-space-between flex-wrap ga-2 pt-4 px-4 px-sm-5">
            <span class="text-subtitle-1 font-weight-bold">Solicitudes de acceso pendientes</span>
            <v-btn
              v-if="puedeVerUsuarios"
              variant="text"
              size="small"
              color="primary"
              :to="{ name: 'usuarios', query: { estado: 'pendiente' } }"
            >
              Ver todas
            </v-btn>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-0">
            <div v-if="!puedeVerUsuarios" class="pa-6 text-center text-body-2 text-onSurfaceVariant">
              No tienes permisos para consultar el directorio de usuarios.
            </div>
            <div v-else-if="solicitudesPendientes.length === 0" class="pa-8 text-center text-body-2 text-onSurfaceVariant">
              <v-icon size="36" color="success" class="mb-2">mdi-check-circle-outline</v-icon>
              <p class="mb-0">No hay solicitudes pendientes de aprobación.</p>
            </div>
            <v-list v-else density="comfortable">
              <v-list-item v-for="sol in solicitudesPendientes" :key="sol.id" class="border-b">
                <v-list-item-title class="font-weight-medium">{{ sol.nombre }}</v-list-item-title>
                <v-list-item-subtitle>
                  {{ sol.email }} · Solicitado {{ formatearFecha(sol.creado_en) }}
                </v-list-item-subtitle>
                <template #append>
                  <div class="d-flex ga-1">
                    <v-btn
                      v-if="puedeAprobar"
                      color="success"
                      size="small"
                      variant="tonal"
                      @click="abrirAprobacion(sol)"
                    >
                      Aprobar
                    </v-btn>
                    <v-btn
                      v-if="puedeAprobar"
                      color="error"
                      size="small"
                      variant="text"
                      icon="mdi-close-circle-outline"
                      aria-label="Rechazar solicitud"
                      @click="abrirRechazo(sol)"
                    />
                    <v-chip v-else size="x-small" color="warning" variant="tonal">Solo lectura</v-chip>
                  </div>
                </template>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-card>
      </v-col>

      <!-- Distribución por roles -->
      <v-col cols="12" lg="5">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-title class="d-flex align-center justify-space-between flex-wrap ga-2 pt-4 px-4 px-sm-5">
            <span class="text-subtitle-1 font-weight-bold">Usuarios por rol</span>
            <v-btn
              v-if="puedeConfigurar"
              variant="text"
              size="small"
              color="primary"
              :to="{ name: 'configuracion' }"
            >
              Configurar
            </v-btn>
          </v-card-title>
          <v-divider />
          <v-card-text>
            <div v-if="distribucionRoles.length === 0" class="text-center py-6 text-body-2 text-onSurfaceVariant">
              Sin roles registrados todavía.
            </div>
            <div v-else class="d-flex flex-column ga-3">
              <div v-for="rol in distribucionRoles" :key="rol.id">
                <div class="d-flex justify-space-between text-body-2 mb-1">
                  <span class="font-weight-medium">{{ rol.nombre }}</span>
                  <span class="text-onSurfaceVariant">{{ rol.usuarios }} usuario(s)</span>
                </div>
                <v-progress-linear
                  :model-value="porcentajeRol(rol.usuarios)"
                  color="primary"
                  height="8"
                  rounded
                />
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <v-row>
      <!-- Consumo por modelo (últimos 7 días) -->
      <v-col cols="12" lg="6">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-title class="pt-4 px-5 text-subtitle-1 font-weight-bold">
            Uso por modelo (últimos 7 días)
          </v-card-title>
          <v-divider />
          <v-card-text>
            <div v-if="consumoPorModelo.length === 0" class="text-center py-6 text-body-2 text-onSurfaceVariant">
              Aún no hay consumo registrado en los últimos 7 días.
            </div>
            <div v-else class="overflow-x-auto">
              <v-table density="compact">
                <thead>
                  <tr>
                    <th>Modelo</th>
                    <th class="text-right">Respuestas</th>
                    <th class="text-right">Tokens</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="m in consumoPorModelo" :key="m.id">
                    <td>
                      <div class="font-weight-medium">{{ m.nombre }}</div>
                      <div class="text-caption text-onSurfaceVariant">{{ m.clave_modelo }}</div>
                    </td>
                    <td class="text-right">{{ formatoNumero(m.mensajes) }}</td>
                    <td class="text-right font-weight-medium">{{ formatoNumero(m.tokens) }}</td>
                  </tr>
                </tbody>
              </v-table>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <!-- Actividad reciente -->
      <v-col cols="12" lg="6">
        <v-card variant="outlined" class="borde rounded-xl h-100">
          <v-card-title class="pt-4 px-5 text-subtitle-1 font-weight-bold">
            Actividad y auditoría reciente
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-0">
            <div v-if="eventosRecientes.length === 0" class="text-center py-8 text-body-2 text-onSurfaceVariant">
              No hay eventos de auditoría registrados todavía.
            </div>
            <v-list v-else density="compact">
              <v-list-item v-for="ev in eventosRecientes" :key="ev.id" class="border-b">
                <v-list-item-title class="text-body-2 font-weight-medium">{{ ev.accion }}</v-list-item-title>
                <v-list-item-subtitle class="text-caption">
                  {{ ev.recurso_tipo }} #{{ ev.recurso_id ?? "—" }} · {{ formatearFecha(ev.creado_en) }}
                </v-list-item-subtitle>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <UserApproveDialog v-model="dialogoAprobar" :user="usuarioEnRevision" />
    <UserRejectDialog v-model="dialogoRechazar" :user="usuarioEnRevision" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import { useQuery } from "@tanstack/vue-query";
import { fetchDashboardResumen, type ISolicitudPendienteResumen } from "@/modules/home/api/dashboard";
import { useAuthStore } from "@/stores/auth";
import type { IUser } from "@/modules/users/types/IUser";
import UserApproveDialog from "@/modules/users/components/UserApproveDialog.vue";
import UserRejectDialog from "@/modules/users/components/UserRejectDialog.vue";

defineOptions({ name: "HomeView" });

const authStore = useAuthStore();

const esAdmin = computed(
  () => authStore.userInfo?.rol === "ADMIN" || (authStore.userInfo?.roles ?? []).includes("ADMIN"),
);
const tienePermiso = (codigo: string) => esAdmin.value || authStore.hasPermission(codigo);

const puedeVerUsuarios = computed(
  () => tienePermiso("usuarios.ver") || tienePermiso("usuarios.aprobar") || tienePermiso("usuarios.editar"),
);
const puedeAprobar = computed(() => tienePermiso("usuarios.aprobar"));
const puedeConfigurar = computed(
  () => tienePermiso("roles.gestionar") || tienePermiso("modelos.gestionar") || tienePermiso("agentes.gestionar"),
);

const { data, isFetching, isError, refetch } = useQuery({
  queryKey: ["dashboard-resumen"],
  queryFn: fetchDashboardResumen,
  staleTime: 10000,
});

const resumen = computed(() => data.value?.data);
const kpis = computed(() => resumen.value?.kpis);
const solicitudesPendientes = computed(() => resumen.value?.solicitudes_pendientes ?? []);
const consumoPorModelo = computed(() => resumen.value?.consumo_por_modelo ?? []);
const distribucionRoles = computed(() => resumen.value?.distribucion_roles ?? []);
const eventosRecientes = computed(() => resumen.value?.eventos_recientes ?? []);

const maxUsuariosRol = computed(() =>
  Math.max(1, ...distribucionRoles.value.map((r) => r.usuarios)),
);

const porcentajeRol = (usuarios: number) => Math.round((usuarios / maxUsuariosRol.value) * 100);

const formatoNumero = (valor?: number) => (valor ?? 0).toLocaleString("es-SV");

const formatearFecha = (iso: string | null) => {
  if (!iso) return "—";
  try {
    return new Date(iso).toLocaleString("es-SV", {
      dateStyle: "short",
      timeStyle: "short",
    });
  } catch {
    return iso;
  }
};

const dialogoAprobar = ref(false);
const dialogoRechazar = ref(false);
const usuarioEnRevision = ref<IUser | null>(null);

const construirUsuarioSolicitud = (sol: ISolicitudPendienteResumen): IUser => ({
  id: sol.id,
  nombre: sol.nombre,
  email: sol.email,
  rol: "USUARIO",
  activo: false,
  estado_registro: "pendiente",
  creado_en: sol.creado_en,
});

const abrirAprobacion = (sol: ISolicitudPendienteResumen) => {
  usuarioEnRevision.value = construirUsuarioSolicitud(sol);
  dialogoAprobar.value = true;
};

const abrirRechazo = (sol: ISolicitudPendienteResumen) => {
  usuarioEnRevision.value = construirUsuarioSolicitud(sol);
  dialogoRechazar.value = true;
};
</script>

<style scoped>
.borde {
  border-color: rgb(var(--v-theme-outlineVariant));
}
</style>
