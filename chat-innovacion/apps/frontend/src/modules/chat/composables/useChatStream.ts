import { ref } from "vue";
import { useQueryClient } from "@tanstack/vue-query";
import { consumirStreamDeChat } from "@/modules/chat/api/stream";
import type { IFuenteWeb } from "@/modules/chat/types/IMensaje";
import { customMessagesAlert } from "@/shared/utils/functions/apiMessagesResponses";

/**
 * Estado de una respuesta en curso.
 *
 * El texto se acumula en memoria mientras llega; cuando el stream termina se
 * invalida la query de mensajes y la respuesta definitiva viene del backend,
 * con su id, estado y tokens. Así no hay dos fuentes de verdad.
 */
export const useChatStream = () => {
  const queryClient = useQueryClient();

  const contenidoParcial = ref("");
  const fuentesParciales = ref<IFuenteWeb[]>([]);
  const estadoGeneracion = ref<string | null>(null);
  const generando = ref(false);
  let cancelar: (() => void) | null = null;

  const limpiarEstado = () => {
    generando.value = false;
    cancelar = null;
    contenidoParcial.value = "";
    fuentesParciales.value = [];
    estadoGeneracion.value = null;
  };

  const refrescar = async (conversacionId: number) => {
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: ["mensajes", conversacionId] }),
      queryClient.invalidateQueries({ queryKey: ["conversaciones"] }),
    ]);
  };

  const enviar = (conversacionId: number, contenido: string, buscarWeb = false, archivos: File[] = []) => {
    if (generando.value) return;

    contenidoParcial.value = "";
    fuentesParciales.value = [];
    estadoGeneracion.value = buscarWeb
      ? "Buscando información actualizada en internet…"
      : archivos.length > 0
        ? "Analizando archivos adjuntos…"
        : null;
    generando.value = true;

    cancelar = consumirStreamDeChat(
      conversacionId,
      contenido,
      {
        onEstado: (estado) => {
          estadoGeneracion.value = estado.mensaje || null;
        },
        onFuentes: (datos) => {
          fuentesParciales.value = datos.fuentes;
          estadoGeneracion.value = null;
          if (datos.error) {
            customMessagesAlert(
              "info",
              "No se pudo consultar internet en este momento; se responderá con el conocimiento del modelo.",
            );
          }
        },
        onFragmento: (texto) => {
          estadoGeneracion.value = null;
          contenidoParcial.value += texto;
        },
        onFin: async () => {
          limpiarEstado();
          await refrescar(conversacionId);
        },
        onError: async (error) => {
          limpiarEstado();
          customMessagesAlert("warning", error.message);
          // El backend guarda el parcial con estado 'error': se refresca igual
          await refrescar(conversacionId);
        },
      },
      buscarWeb,
      archivos,
    );
  };

  /**
   * Detiene la generación. Cerrar la conexión es la señal: el backend lo
   * detecta y guarda lo generado hasta ese punto como 'cancelado'.
   */
  const detener = async (conversacionId: number) => {
    if (cancelar === null) return;

    cancelar();
    limpiarEstado();
    await refrescar(conversacionId);
  };

  return { contenidoParcial, fuentesParciales, estadoGeneracion, generando, enviar, detener };
};

export default useChatStream;
