import { useAuthStore } from "@/stores/auth";
import type { IFuenteWeb } from "@/modules/chat/types/IMensaje";

/** Eventos que emite POST /api/conversaciones/{id}/mensajes */
export interface EventosStream {
  onInicio?: (_mensajeId: number) => void;
  onEstado?: (_estado: { fase: string; mensaje: string }) => void;
  onFuentes?: (_datos: { fuentes: IFuenteWeb[]; error?: boolean }) => void;
  onFragmento: (_texto: string) => void;
  onFin: (_datos: {
    mensaje_id: number;
    tokens_prompt: number | null;
    tokens_respuesta: number | null;
    fuentes_web?: IFuenteWeb[];
  }) => void;
  onError: (_error: { codigo: string; message: string }) => void;
}

/**
 * Consume el stream SSE de una respuesta del modelo.
 *
 * No se usa `EventSource`: solo admite GET y aquí hace falta enviar el mensaje
 * en el cuerpo y el JWT en una cabecera. Con `fetch` + `ReadableStream` se
 * logra lo mismo y además el `AbortController` sirve de cancelación: cerrar
 * la conexión es la señal que el backend detecta para guardar el parcial.
 *
 * Vive fuera de la capa `api/` porque no es una petición Axios: usa `fetch`
 * directo para poder leer el cuerpo a medida que llega.
 *
 * @returns función para cancelar la generación en curso
 */
export const consumirStreamDeChat = (
  conversacionId: number,
  contenido: string,
  eventos: EventosStream,
  buscarWeb = false,
  archivos: File[] = [],
): (() => void) => {
  const authStore = useAuthStore();
  const controlador = new AbortController();
  const baseUrl = (import.meta as unknown as { env: { VITE_API_URL: string } }).env.VITE_API_URL;

  const leer = async () => {
    let respuesta: Response;

    const tieneArchivos = archivos.length > 0;
    const headers: Record<string, string> = {
      Accept: "text/event-stream",
      Authorization: `Bearer ${authStore.token ?? ""}`,
    };

    let body: BodyInit;
    if (tieneArchivos) {
      const formData = new FormData();
      if (contenido.trim() !== "") {
        formData.append("contenido", contenido);
      }
      formData.append("buscar_web", buscarWeb ? "1" : "0");
      for (const archivo of archivos) {
        formData.append("archivos[]", archivo);
      }
      body = formData;
    } else {
      headers["Content-Type"] = "application/json";
      body = JSON.stringify({ contenido, buscar_web: buscarWeb });
    }

    try {
      respuesta = await fetch(`${baseUrl}/api/conversaciones/${conversacionId}/mensajes`, {
        method: "POST",
        signal: controlador.signal,
        headers,
        body,
      });
    } catch (error) {
      if ((error as Error).name !== "AbortError") {
        eventos.onError({ codigo: "SIN_CONEXION", message: "No se pudo conectar con el servidor" });
      }
      return;
    }

    // Un error de validación o de permisos llega como JSON con su status,
    // no como stream: el backend valida antes de abrir el event stream
    if (!respuesta.ok) {
      const cuerpo = await respuesta.json().catch(() => null);
      eventos.onError({
        codigo: cuerpo?.codigo ?? "ERROR",
        message: cuerpo?.message ?? "No se pudo enviar el mensaje",
      });
      return;
    }

    if (respuesta.body === null) {
      eventos.onError({ codigo: "SIN_RESPUESTA", message: "El servidor no devolvió contenido" });
      return;
    }

    const lector = respuesta.body.getReader();
    const decodificador = new TextDecoder();
    let buffer = "";

    try {
      for (;;) {
        const { done, value } = await lector.read();
        if (done) break;

        buffer += decodificador.decode(value, { stream: true });

        // Los eventos SSE se separan por una línea en blanco; el último trozo
        // puede venir incompleto, así que se conserva para la vuelta siguiente
        const bloques = buffer.split("\n\n");
        buffer = bloques.pop() ?? "";

        for (const bloque of bloques) {
          procesarBloque(bloque, eventos);
        }
      }
    } catch (error) {
      if ((error as Error).name !== "AbortError") {
        eventos.onError({ codigo: "STREAM_INTERRUMPIDO", message: "Se perdió la conexión durante la respuesta" });
      }
    }
  };

  void leer();

  return () => controlador.abort();
};

const procesarBloque = (bloque: string, eventos: EventosStream): void => {
  let nombre = "";
  const lineasDatos: string[] = [];

  for (const linea of bloque.split("\n")) {
    if (linea.startsWith("event:")) nombre = linea.slice(6).trim();
    else if (linea.startsWith("data:")) lineasDatos.push(linea.slice(5).trim());
  }

  const crudo = lineasDatos.join("\n");
  if (nombre === "" || crudo === "" || crudo === "</stream>") return;

  let datos: Record<string, unknown>;
  try {
    datos = JSON.parse(crudo);
  } catch {
    return; // un evento ilegible no debe cortar la respuesta
  }

  switch (nombre) {
    case "inicio":
      eventos.onInicio?.(datos.mensaje_id as number);
      break;
    case "estado":
      eventos.onEstado?.({
        fase: String(datos.fase ?? ""),
        mensaje: String(datos.mensaje ?? ""),
      });
      break;
    case "fuentes":
      eventos.onFuentes?.({
        fuentes: Array.isArray(datos.fuentes) ? (datos.fuentes as IFuenteWeb[]) : [],
        error: Boolean(datos.error),
      });
      break;
    case "fragmento":
      eventos.onFragmento(String(datos.texto ?? ""));
      break;
    case "fin":
      eventos.onFin(datos as unknown as Parameters<EventosStream["onFin"]>[0]);
      break;
    case "error":
      eventos.onError({
        codigo: String(datos.codigo ?? "ERROR"),
        message: String(datos.message ?? "No se pudo completar la respuesta"),
      });
      break;
  }
};
