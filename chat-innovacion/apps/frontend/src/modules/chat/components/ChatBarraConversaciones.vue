<template>
  <aside
    class="barra-conversaciones d-flex flex-column"
    :class="{ 'barra-conversaciones--abierta': abierta }"
  >
    <div class="pa-3 d-flex align-center ga-2">
      <button type="button" class="boton-nueva flex-grow-1" @click="emit('nueva')">
        <v-icon size="18">mdi-plus</v-icon>
        <span>Nueva conversación</span>
      </button>
      <v-btn
        class="boton-cerrar-movil flex-shrink-0"
        icon="mdi-close"
        size="small"
        variant="text"
        aria-label="Cerrar historial de conversaciones"
        @click="emit('cerrar')"
      />
    </div>

    <div class="flex-grow-1 overflow-y-auto px-3 pb-3">
      <template v-if="conversaciones.length">
        <p class="rotulo">Conversaciones</p>

        <button
          v-for="conversacion in conversaciones"
          :key="conversacion.id"
          type="button"
          class="item"
          :class="{ 'item--activo': conversacion.id === seleccionada }"
          @click="emit('seleccionar', conversacion.id)"
        >
          <v-icon size="16" class="flex-shrink-0">mdi-message-outline</v-icon>
          <span class="titulo">{{ conversacion.titulo }}</span>
          <v-btn
            class="borrar"
            icon="mdi-delete-outline"
            size="28"
            variant="text"
            :title="`Eliminar ${conversacion.titulo}`"
            :aria-label="`Eliminar ${conversacion.titulo}`"
            @click.stop="emit('eliminar', conversacion)"
          />
        </button>
      </template>

      <div v-else-if="cargando" class="pa-2">
        <v-skeleton-loader type="list-item@3" class="bg-transparent" />
      </div>

      <p v-else class="text-body-2 text-center pa-6 vacio">Aún no tienes conversaciones</p>
    </div>

    <div class="pa-3 pt-0 d-flex flex-column ga-2">
      <button type="button" class="boton-agentes" @click="emit('gestionar-agentes')">
        <v-icon size="18">mdi-robot-outline</v-icon>
        <span>Agentes y Workspace</span>
      </button>
      <button type="button" class="boton-moodle" @click="emit('gestionar-moodle')">
        <v-icon size="18">mdi-school-outline</v-icon>
        <span>Conectar Moodle</span>
      </button>
    </div>
  </aside>
</template>

<script setup lang="ts">
import type { IConversacion } from "@/modules/chat/types/IConversacion";

defineProps<{
  conversaciones: IConversacion[];
  seleccionada: number | null;
  cargando?: boolean;
  abierta?: boolean;
}>();

const emit = defineEmits<{
  (_e: "seleccionar", _id: number): void;
  (_e: "nueva"): void;
  (_e: "eliminar", _conversacion: IConversacion): void;
  (_e: "gestionar-moodle"): void;
  (_e: "gestionar-agentes"): void;
  (_e: "cerrar"): void;
}>();
</script>

<style scoped>
/*
 * Barra oscura, como ChatGPT: separa el historial del área de lectura sin
 * necesitar una línea divisoria, y baja el peso visual de una lista que se
 * consulta de reojo. Los colores van literales y no por tokens del tema
 * porque el tema es claro y esta superficie es la excepción.
 */
.barra-conversaciones {
  width: 272px;
  min-width: 272px;
  background-color: rgb(var(--v-chat-panel));
  color: rgb(var(--v-chat-panel-texto));
}

/*
 * Los `v-icon` de Vuetify traen `opacity: .87` y, sobre un fondo oscuro, eso
 * basta para que el conjunto se lea apagado. Aquí se fuerza opacidad plena:
 * estos colores ya están calculados contra #0f1535 y no deben atenuarse.
 */
.barra-conversaciones :deep(.v-icon) {
  opacity: 1;
  color: inherit;
}

/*
 * Un <button> sin `background` declarado hereda el gris del navegador
 * (#efefef en Chrome). Con el texto claro de esta barra encima daba 1,05:1
 * y la conversación quedaba ilegible. Nunca dejar el fondo implícito aquí.
 *
 * Va con `:where()` para que tenga especificidad 0 y no pise a las reglas
 * de abajo: declarado como selector normal ganaba a `.item--activo` por
 * orden de aparición y dejaba el seleccionado sin su fondo.
 */
.barra-conversaciones :where(button) {
  background-color: transparent;
  /*
   * `border: none` es tan necesario como el fondo: sin declararlo, el
   * navegador pinta su borde 3D (`2px outset white`), que sobre la barra
   * oscura se veía como un marco lavanda y parecía un anillo de foco
   * pegado. Era el único contorno duro de toda la barra.
   */
  border: none;
  font-family: inherit;
}

/*
 * Acción principal de la barra, en primario sólido como `.btn-primario` de
 * HubGOES. Con el contorno tenue anterior pesaba lo mismo que una fila del
 * historial y no se leía como el botón que empieza algo.
 */
.boton-nueva {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 10px 12px;
  border: none;
  border-radius: 10px;
  background-color: rgb(var(--v-chat-panel-boton)) !important;
  color: rgb(var(--v-chat-panel-boton-texto));
  font-size: 0.875rem;
  font-weight: 500;
  transition: background-color 0.18s ease;
}

.boton-nueva:hover {
  background-color: rgb(var(--v-chat-panel-boton-hover)) !important;
}

.boton-agentes,
.boton-moodle {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 9px 12px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 10px;
  background-color: transparent;
  color: rgb(var(--v-chat-panel-texto));
  font-size: 0.8125rem;
  transition: background-color 0.18s ease;
}

.boton-agentes:hover,
.boton-moodle:hover {
  background-color: rgba(255, 255, 255, 0.08);
}

.rotulo {
  font-size: 0.6875rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  /* 5,1:1 sobre #0f1535 */
  color: rgb(var(--v-chat-panel-apagado));
  padding: 14px 12px 6px;
  margin: 0;
}

/*
 * Misma geometría que `.boton-nueva`: igual inset, igual radio y altura
 * equivalente. Antes el item era 8px más ancho y arrancaba 4px antes, así
 * que la columna de la barra lateral se veía escalonada.
 */
.item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 10px 12px;
  border-radius: 10px;
  color: rgb(var(--v-chat-panel-texto));
  font-size: 0.875rem;
  text-align: left;
  transition: background-color 0.15s ease;
}

.item:hover {
  background-color: rgba(255, 255, 255, 0.08);
}

/*
 * El seleccionado necesita 3:1 contra el fondo para distinguirse sin depender
 * del color: rgba(255,255,255,.16) daba 1,60:1 y era imperceptible. #65697e
 * da 3,29:1, y el texto blanco encima 5,42:1. La barra de acento añade una
 * segunda pista que no es cromática.
 */
.item--activo {
  background-color: rgb(var(--v-chat-panel-activo));
  color: #ffffff;
  font-weight: 500;
  box-shadow: inset 3px 0 0 0 rgb(var(--v-chat-panel-marca));
}

/* El v-btn de borrar también arrastra la opacidad de su overlay */
.borrar :deep(.v-btn__overlay) {
  opacity: 0;
}

.titulo {
  flex-grow: 1;
  min-width: 0;
  margin-right: 4px;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

/*
 * El botón de borrar aparece al apuntar, pero sigue siendo alcanzable con el
 * teclado: `:focus-within` lo revela al tabular.
 *
 * Al apuntarlo se pone rojo: borrar una conversación no tiene deshacer, y el
 * color es la única señal previa de que la acción es destructiva.
 */
.borrar {
  flex-shrink: 0;
  opacity: 0;
  color: rgb(var(--v-chat-panel-texto)) !important;
  transition:
    opacity 0.15s ease,
    color 0.15s ease;
}

.borrar:hover,
.borrar:focus-visible {
  color: #ff8a9b !important;
}

.item:hover .borrar,
.item:focus-within .borrar,
.item--activo .borrar {
  opacity: 1;
}

.vacio {
  color: rgb(var(--v-chat-panel-apagado));
}

.boton-cerrar-movil {
  display: none;
  color: rgb(var(--v-chat-panel-texto)) !important;
}

@media screen and (max-width: 960px) {
  .barra-conversaciones {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    z-index: 30;
    width: min(85vw, 300px);
    min-width: 0;
    transform: translateX(-100%);
    transition: transform 0.22s ease;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
  }

  .barra-conversaciones--abierta {
    transform: translateX(0);
  }

  .boton-cerrar-movil {
    display: inline-flex;
  }

  .borrar {
    opacity: 1;
  }
}
</style>
