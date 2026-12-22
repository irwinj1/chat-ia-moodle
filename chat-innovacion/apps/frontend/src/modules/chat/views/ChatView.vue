<template>
  <div class="d-flex pantalla-chat">
    <div
      v-if="barraAbierta"
      class="telon-movil"
      aria-hidden="true"
      @click="barraAbierta = false"
    />

    <ChatBarraConversaciones
      :conversaciones="conversaciones"
      :seleccionada="conversacionId"
      :cargando="cargandoConversaciones"
      :abierta="barraAbierta"
      @seleccionar="seleccionar"
      @nueva="abrirNueva"
      @eliminar="confirmarBorrado"
      @gestionar-moodle="abrirMoodle"
      @gestionar-agentes="abrirAgentes"
      @cerrar="barraAbierta = false"
    />

    <section class="d-flex flex-column flex-grow-1 area-chat">
      <ChatSelectores
        v-model:modelo-id="modeloId"
        :agente-id="agenteId"
        :modelos="modelos"
        :modelo-conversacion="modeloDeLaConversacion"
        :agentes="agentes"
        :agente-conversacion="agenteDeLaConversacion"
        :bloqueado="generando"
        @update:agente-id="cambiarAgente"
        @abrir-historial="barraAbierta = true"
      />

      <div ref="contenedorMensajes" class="flex-grow-1 overflow-y-auto">
        <div v-if="conversacionId === null" class="pantalla-vacia">
          <v-icon size="56" color="primary">mdi-message-text-outline</v-icon>
          <h2 class="text-h5 font-weight-bold text-onSurface mt-4 mb-2">¿En qué te ayudo hoy?</h2>
          <p class="text-body-2 text-onSurfaceVariant mb-6">Escribe tu pregunta abajo, o prueba con una de estas</p>

          <!-- Sugerencias: una pantalla en blanco no dice qué se puede pedir -->
          <div class="sugerencias">
            <button
              v-for="sugerencia in sugerencias"
              :key="sugerencia"
              type="button"
              class="sugerencia"
              :disabled="!puedeEscribir"
              @click="enviarMensaje(sugerencia)"
            >
              {{ sugerencia }}
            </button>
          </div>
        </div>

        <template v-else>
          <ChatMensaje
            v-for="mensaje in mensajes"
            :key="mensaje.id"
            :mensaje="mensaje"
            :nombre-usuario="nombreUsuario"
          />

          <ChatMensaje
            v-if="generando"
            :mensaje="mensajeEnCurso"
            :nombre-usuario="nombreUsuario"
            :estado-generacion="estadoGeneracion"
            generando
          />
        </template>
      </div>

      <ChatEntrada
        v-model:buscar-web="buscarWeb"
        :generando="generando"
        :deshabilitado="!puedeEscribir"
        @enviar="enviarMensaje"
        @detener="detenerGeneracion"
      />
    </section>

    <MoodleConnectionDialog v-model:show="dialogoMoodle" />
    <CentroAgentesDialog v-model:show="dialogoAgentes" />

    <AppDialog
      :show="dialogoBorrado"
      title="Eliminar conversación"
      question="Se borrarán también todos sus mensajes. Esta acción no se puede deshacer."
      confirm-text="Eliminar"
      show-confirm-button
      :loading-confirm-btn="deleteConversacion.isPending.value"
      @close-dialog="cerrarDialogoBorrado"
      @confirm-action="eliminarConversacion"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from "vue";
import ChatBarraConversaciones from "@/modules/chat/components/ChatBarraConversaciones.vue";
import ChatSelectores from "@/modules/chat/components/ChatSelectores.vue";
import ChatMensaje from "@/modules/chat/components/ChatMensaje.vue";
import ChatEntrada from "@/modules/chat/components/ChatEntrada.vue";
import MoodleConnectionDialog from "@/modules/moodle/components/MoodleConnectionDialog.vue";
import CentroAgentesDialog from "@/modules/agentes/components/CentroAgentesDialog.vue";
import useConversaciones from "@/modules/chat/composables/query/useConversaciones";
import useMensajes from "@/modules/chat/composables/query/useMensajes";
import useModelos from "@/modules/chat/composables/query/useModelos";
import useAgentes from "@/modules/chat/composables/query/useAgentes";
import useAddConversacion from "@/modules/chat/composables/mutation/useAddConversacion";
import useUpdateConversacion from "@/modules/chat/composables/mutation/useUpdateConversacion";
import useDeleteConversacion from "@/modules/chat/composables/mutation/useDeleteConversacion";
import { useChatStream } from "@/modules/chat/composables/useChatStream";
import type { IConversacion } from "@/modules/chat/types/IConversacion";
import type { IMensaje } from "@/modules/chat/types/IMensaje";
import { useAuthStore } from "@/stores/auth";

defineOptions({ name: "ChatView" });

const authStore = useAuthStore();

const conversacionId = ref<number | null>(null);
const modeloId = ref<number | null>(null);
const agenteId = ref<number | null>(null);
const buscarWeb = ref(false);
const contenedorMensajes = ref<HTMLElement | null>(null);
const dialogoBorrado = ref(false);
const dialogoMoodle = ref(false);
const dialogoAgentes = ref(false);
const barraAbierta = ref(false);
const conversacionABorrar = ref<IConversacion | null>(null);

const paramsConversaciones = ref({ page: 1, per_page: 50 });
const { data: datosConversaciones, isFetching: cargandoConversaciones } = useConversaciones(paramsConversaciones);
const { data: datosMensajes } = useMensajes(conversacionId);
const { data: datosModelos } = useModelos();
const { data: datosAgentes } = useAgentes();

const addConversacion = useAddConversacion();
const updateConversacion = useUpdateConversacion();
const deleteConversacion = useDeleteConversacion();
const { contenidoParcial, fuentesParciales, estadoGeneracion, generando, enviar, detener } = useChatStream();

const conversaciones = computed(() => datosConversaciones.value?.data ?? []);
const mensajes = computed(() => datosMensajes.value?.data ?? []);
const modelos = computed(() => datosModelos.value?.data ?? []);
const agentes = computed(() => datosAgentes.value?.data ?? []);

const puedeEscribir = computed(() => modeloId.value !== null && !generando.value);

const nombreUsuario = computed(() => authStore.userInfo?.nombre_completo ?? "");

const sugerencias = [
  "Resume este texto en tres puntos",
  "Redacta un correo formal para solicitar información",
  "Explícame este concepto con un ejemplo",
];

/**
 * Nombre del modelo con el que se abrió la conversación. Hace falta porque
 * puede haber sido deshabilitado y entonces no viene en /api/modelos: sin
 * esto el selector mostraría su id en crudo.
 */
const modeloDeLaConversacion = computed(() => {
  const conversacion = conversaciones.value.find((c) => c.id === conversacionId.value);
  if (!conversacion?.modelo_id) return null;

  return { id: conversacion.modelo_id, nombre: conversacion.modelo_nombre ?? "Modelo retirado" };
});

const agenteDeLaConversacion = computed(() => {
  const conversacion = conversaciones.value.find((c) => c.id === conversacionId.value);
  if (!conversacion?.agente_id) return null;

  return { id: conversacion.agente_id, nombre: conversacion.agente_nombre ?? "Asistente retirado" };
});

/** Burbuja temporal mientras llega la respuesta; se descarta al terminar */
const mensajeEnCurso = computed<IMensaje>(() => ({
  id: -1,
  rol: "asistente",
  contenido: contenidoParcial.value,
  estado: "completo",
  tokens_prompt: null,
  tokens_respuesta: null,
  modelo_id: modeloId.value,
  fuentes_web: fuentesParciales.value,
  creado_en: null,
}));

// Preselecciona el primer modelo disponible. No se elige agente: esto es un
// chat general y el backend usa el prompt neutro de config/chat.php.
watch(modelos, (lista) => {
  if (modeloId.value === null && lista.length > 0) modeloId.value = lista[0].id;
});

const bajarAlFinal = async () => {
  await nextTick();
  const caja = contenedorMensajes.value;
  if (caja) caja.scrollTop = caja.scrollHeight;
};

watch([mensajes, contenidoParcial], bajarAlFinal);

const seleccionar = (id: number) => {
  if (generando.value) return;

  conversacionId.value = id;
  barraAbierta.value = false;

  const conversacion = conversaciones.value.find((c) => c.id === id);
  if (conversacion) {
    modeloId.value = conversacion.modelo_id;
    agenteId.value = conversacion.agente_id ?? null;
  }
};

const abrirNueva = () => {
  if (generando.value) return;
  conversacionId.value = null;
  agenteId.value = null;
  barraAbierta.value = false;
};

const abrirMoodle = () => {
  barraAbierta.value = false;
  dialogoMoodle.value = true;
};

const abrirAgentes = () => {
  barraAbierta.value = false;
  dialogoAgentes.value = true;
};

const cambiarAgente = async (nuevoAgenteId: number | null) => {
  if (generando.value) return;
  agenteId.value = nuevoAgenteId;

  if (conversacionId.value !== null) {
    await updateConversacion.mutateAsync({
      id: conversacionId.value,
      agente_id: nuevoAgenteId,
    });
  }
};

/**
 * Si no hay conversación abierta, la primera pregunta la crea. Así el usuario
 * escribe directamente sin un paso previo de "crear conversación".
 */
const enviarMensaje = async (texto: string, archivos: File[] = []) => {
  if (modeloId.value === null) return;

  if (conversacionId.value === null) {
    const creada = await addConversacion.mutateAsync({
      modelo_id: modeloId.value,
      agente_id: agenteId.value,
    });
    conversacionId.value = creada.data.id;
  } else {
    // Si el usuario cambió el modelo o el asistente dentro de una conversación ya creada,
    // persistirlo en el backend antes de enviar el mensaje.
    const actual = conversaciones.value.find((c) => c.id === conversacionId.value);
    const cambioModelo = actual && actual.modelo_id !== modeloId.value;
    const cambioAgente = actual && (actual.agente_id ?? null) !== (agenteId.value ?? null);
    if (cambioModelo || cambioAgente) {
      await updateConversacion.mutateAsync({
        id: conversacionId.value,
        ...(cambioModelo ? { modelo_id: modeloId.value } : {}),
        ...(cambioAgente ? { agente_id: agenteId.value } : {}),
      });
    }
  }

  enviar(conversacionId.value, texto, buscarWeb.value, archivos);
};

const detenerGeneracion = async () => {
  if (conversacionId.value !== null) await detener(conversacionId.value);
};

const confirmarBorrado = (conversacion: IConversacion) => {
  conversacionABorrar.value = conversacion;
  dialogoBorrado.value = true;
};

const cerrarDialogoBorrado = () => {
  dialogoBorrado.value = false;
  conversacionABorrar.value = null;
};

const eliminarConversacion = async () => {
  if (conversacionABorrar.value === null) return;

  const borrada = conversacionABorrar.value.id;
  await deleteConversacion.mutateAsync(borrada);

  if (conversacionId.value === borrada) conversacionId.value = null;

  cerrarDialogoBorrado();
};
</script>

<style scoped>
/*
 * El chat ocupa toda la altura y no va dentro de una tarjeta: el marco
 * redondeado encogía el área de lectura y rompía el efecto de las filas a
 * ancho completo del mensaje.
 *
 * La altura sale de v-main, que ya descuenta la app-bar: `100%` en vez de
 * un `calc(100vh - 112px)` con un número adivinado, que dejaba una franja
 * blanca al pie cuando la barra medía otra cosa.
 */
.pantalla-chat {
  position: relative;
  height: 100%;
  overflow: hidden;
  background-color: rgb(var(--v-theme-surface));

  /*
   * Un único ancho para la columna de lectura, heredado por el selector,
   * los mensajes y el compositor. Antes cada componente tenía su 780px y
   * su propio padding, y los tres acababan en ejes distintos: el selector
   * quedaba ~175px a la izquierda del eje de la conversación.
   */
  --ancho-columna: 768px;
  --margen-columna: 24px;
}

.telon-movil {
  display: none;
}

.area-chat {
  min-width: 0;
}

.pantalla-vacia {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  text-align: center;
  padding: 24px;
}

/*
 * Mismo ancho que el compositor y los mensajes: con 560px fijo las
 * sugerencias quedaban 46px dentro del borde del compositor y los dos
 * bloques centrados no compartían bordes.
 */
.sugerencias {
  display: grid;
  gap: 12px;
  width: 100%;
  max-width: calc(var(--ancho-columna, 768px) - var(--margen-columna, 24px) * 2);
}

/*
 * Tarjetas con el acabado de HubGOES: radio generoso, sombra difusa en dos
 * capas y el levantamiento de 3px al apuntar que usa su `.tarjeta-enlace`.
 */
.sugerencia {
  padding: 14px 18px;
  border: 1px solid rgb(var(--v-borde-tarjeta));
  border-radius: 16px;
  background-color: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-onSurface));
  font-size: 0.875rem;
  text-align: left;
  box-shadow: var(--v-sombra-suave);
  transition:
    transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
    border-color 0.22s ease,
    box-shadow 0.22s ease;
}

.sugerencia:hover:not(:disabled) {
  transform: translateY(-3px);
  border-color: rgb(var(--v-theme-primary));
  box-shadow: var(--v-sombra-media);
}

/* Quien pide menos animación no recibe el desplazamiento */
@media (prefers-reduced-motion: reduce) {
  .sugerencia {
    transition: border-color 0.22s ease;
  }

  .sugerencia:hover:not(:disabled) {
    transform: none;
  }
}

.sugerencia:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media screen and (max-width: 960px) {
  .telon-movil {
    display: block;
    position: absolute;
    inset: 0;
    z-index: 20;
    background-color: rgba(5, 28, 71, 0.45);
  }

  .sugerencias {
    max-width: 100%;
  }
}

@media screen and (max-width: 600px) {
  .pantalla-chat {
    --margen-columna: 14px;
  }

  .pantalla-vacia {
    padding: 16px;
  }
}
</style>
