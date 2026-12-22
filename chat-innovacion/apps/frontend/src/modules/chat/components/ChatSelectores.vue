<template>
  <div class="cabecera">
    <div class="d-flex align-end flex-wrap ga-3 contenido">
      <v-btn
        class="boton-historial-movil"
        variant="tonal"
        color="primary"
        size="small"
        prepend-icon="mdi-forum-outline"
        aria-label="Abrir historial de conversaciones"
        @click="emit('abrir-historial')"
      >
        Conversaciones
      </v-btn>

      <!--
        Es un <span>, no un <label for>: Vuetify no pone el id en el <input>
        real, así que el `for` apuntaría a un wrapper y el lector de pantalla
        no anunciaría nada. La etiqueta accesible va en el propio control.
      -->
      <div class="bloque-modelo">
        <span class="rotulo-modelo" aria-hidden="true">Modelo</span>

        <v-select
          :model-value="modeloId"
          aria-label="Modelo de IA"
          :items="opciones"
          item-title="nombre"
          item-value="id"
          variant="solo-filled"
          flat
          density="compact"
          hide-details
          :disabled="bloqueado"
          menu-icon="mdi-chevron-down"
          class="selector-modelo"
          @update:model-value="emit('update:modeloId', $event)"
        >
          <!-- El slot entrega la opción ya desenvuelta, sin `.raw` -->
          <template #item="{ props: itemProps, item }">
            <v-list-item v-bind="itemProps" :disabled="item.noDisponible" :subtitle="item.clave_modelo" />
          </template>
        </v-select>
      </div>

      <div v-if="mostrarSelectorAgente" class="bloque-modelo">
        <span class="rotulo-modelo" aria-hidden="true">Asistente</span>

        <v-select
          :model-value="agenteId ?? null"
          aria-label="Asistente especializado"
          :items="opcionesAgentes"
          item-title="nombre"
          item-value="id"
          variant="solo-filled"
          flat
          density="compact"
          hide-details
          :disabled="bloqueado || agenteBloqueado"
          menu-icon="mdi-chevron-down"
          class="selector-modelo"
          @update:model-value="emit('update:agenteId', $event)"
        >
          <template #item="{ props: itemProps, item }">
            <v-list-item v-bind="itemProps" :disabled="item.noDisponible" :subtitle="item.descripcion" />
          </template>
        </v-select>
      </div>

      <v-spacer />

      <v-chip v-if="sinModelos" color="warning" size="small" variant="tonal">
        <v-icon start size="14">mdi-alert-outline</v-icon>
        No tienes modelos asignados
      </v-chip>

      <v-chip v-else-if="actualNoDisponible" color="warning" size="small" variant="tonal">
        <v-icon start size="14">mdi-alert-outline</v-icon>
        Ese modelo ya no está disponible, elige otro
      </v-chip>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";
import type { IAgente } from "@/modules/chat/types/IAgente";

/** Una opción del selector; `noDisponible` marca la del modelo retirado */
interface IOpcionModelo {
  id: number;
  nombre: string;
  clave_modelo?: string;
  noDisponible?: boolean;
}

interface IOpcionAgente {
  id: number | null;
  nombre: string;
  descripcion?: string;
  noDisponible?: boolean;
}

const props = defineProps<{
  modelos: IModeloIa[];
  modeloId: number | null;
  /** Modelo con el que se abrió la conversación, aunque ya no se pueda usar */
  modeloConversacion?: { id: number; nombre: string } | null;
  agentes?: IAgente[];
  agenteId?: number | null;
  /** Agente con el que se abrió la conversación, aunque ya no esté asignado al usuario */
  agenteConversacion?: { id: number; nombre: string } | null;
  agenteBloqueado?: boolean;
  bloqueado?: boolean;
}>();

const emit = defineEmits<{
  (_e: "update:modeloId", _id: number): void;
  (_e: "update:agenteId", _id: number | null): void;
  (_e: "abrir-historial"): void;
}>();

const sinModelos = computed(() => props.modelos.length === 0);

const actualNoDisponible = computed(
  () => props.modeloId !== null && !props.modelos.some((m) => m.id === props.modeloId),
);

const opciones = computed<IOpcionModelo[]>(() => {
  const disponibles: IOpcionModelo[] = props.modelos.map((m) => ({
    id: m.id,
    nombre: m.nombre,
    clave_modelo: m.clave_modelo,
  }));

  if (!actualNoDisponible.value || props.modeloId === null) return disponibles;

  return [
    {
      id: props.modeloId,
      nombre: `${props.modeloConversacion?.nombre ?? "Modelo retirado"} (no disponible)`,
      noDisponible: true,
    },
    ...disponibles,
  ];
});

const listaAgentes = computed(() => props.agentes ?? []);

const mostrarSelectorAgente = computed(
  () => listaAgentes.value.length > 0 || (props.agenteId !== undefined && props.agenteId !== null),
);

const agenteActualNoDisponible = computed(
  () =>
    props.agenteId !== undefined &&
    props.agenteId !== null &&
    !listaAgentes.value.some((a) => a.id === props.agenteId),
);

const opcionesAgentes = computed<IOpcionAgente[]>(() => {
  const base: IOpcionAgente[] = [
    {
      id: null,
      nombre: "Sin asistente (chat general)",
      descripcion: "Conversación libre sin instrucciones especializadas",
    },
    ...listaAgentes.value.map((a) => ({
      id: a.id,
      nombre: a.nombre,
      descripcion: a.descripcion,
    })),
  ];

  if (!agenteActualNoDisponible.value || props.agenteId === undefined || props.agenteId === null) {
    return base;
  }

  return [
    {
      id: props.agenteId,
      nombre: `${props.agenteConversacion?.nombre ?? "Asistente retirado"} (no disponible)`,
      noDisponible: true,
    },
    ...base,
  ];
});
</script>

<style scoped>
.cabecera {
  border-bottom: 1px solid rgb(var(--v-theme-outlineVariant));
  background-color: rgb(var(--v-theme-surface));
  padding: 12px 0;
}

/*
 * Mismo ancho y centrado que los mensajes y el compositor: antes el
 * selector quedaba pegado al borde izquierdo mientras el resto del chat
 * iba centrado, y no compartía eje con nada.
 */
.contenido {
  max-width: var(--ancho-columna, 768px);
  margin: 0 auto;
  padding: 0 var(--margen-columna, 24px);
}

/*
 * Rótulo en lugar de la etiqueta flotante de Material.
 *
 * La etiqueta flotante recorta el borde superior del campo y es un lenguaje
 * de formulario que no se usa en ningún otro sitio del chat. HubGOES pone el
 * rótulo fuera (`.etiqueta-campo`) y deja el campo limpio.
 *
 * Va encima y no delante: en línea empujaba el campo 86px a la derecha del
 * eje que comparten el compositor y los mensajes.
 */
.rotulo-modelo {
  display: block;
  margin-bottom: 4px;
  font-size: 0.75rem;
  font-weight: 500;
  letter-spacing: 0.02em;
  color: rgb(var(--v-theme-onSurfaceVariant));
}

/*
 * 420px y no 340: una clave como `gemini/gemini-3.1-pro-preview` mide 247px
 * a 16px, y con 340 la zona de texto se quedaba en 264px menos la flecha,
 * justo al límite. Los nombres de modelo solo se alargan con el tiempo.
 */
.bloque-modelo {
  min-width: 0;
}

.selector-modelo {
  min-width: 240px;
  max-width: 400px;
}

/*
 * Campo relleno y sin marco, como `.campo` de HubGOES: superficie propia,
 * radio de 0.75rem y foco con halo en vez de un borde duro. El `outlined`
 * de Vuetify dibujaba el único contorno brillante de la pantalla y atraía
 * la vista por encima de la conversación.
 */
.selector-modelo :deep(.v-field) {
  border-radius: 0.75rem;
  background-color: rgb(var(--v-theme-surfaceVariant));
  box-shadow: inset 0 0 0 1px rgb(var(--v-theme-outlineVariant));
  font-size: 0.875rem;
  transition:
    box-shadow 0.18s,
    background-color 0.18s;
}

.selector-modelo :deep(.v-field:hover) {
  box-shadow: inset 0 0 0 1px rgb(var(--v-theme-outline));
}

.selector-modelo :deep(.v-field--focused) {
  box-shadow:
    inset 0 0 0 1px rgb(var(--v-theme-primary)),
    0 0 0 4px rgba(var(--v-theme-primary), 0.14);
}

/* La flecha, en el color de marca y no en el gris por defecto */
.selector-modelo :deep(.v-field__append-inner .v-icon) {
  color: rgb(var(--v-theme-primary));
  opacity: 1;
}

/*
 * Si el nombre no cabe, se recorta con puntos suspensivos en vez de empujar
 * el campo o solaparse con la flecha.
 */
.selector-modelo :deep(.v-select__selection-text) {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.boton-historial-movil {
  display: none;
}

@media screen and (max-width: 960px) {
  .boton-historial-movil {
    display: inline-flex;
  }
}

@media screen and (max-width: 600px) {
  .cabecera {
    padding: 10px 0;
  }

  .bloque-modelo {
    flex: 1 1 100%;
    width: 100%;
  }

  .selector-modelo {
    min-width: 0;
    max-width: 100%;
    width: 100%;
  }
}
</style>
