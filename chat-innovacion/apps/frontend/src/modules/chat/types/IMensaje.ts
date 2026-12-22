/** Coincide con las constantes de MntMensaje en el backend */
export type RolMensaje = "usuario" | "asistente" | "sistema";

export type EstadoMensaje = "completo" | "cancelado" | "error";

export interface IFuenteWeb {
  titulo: string;
  url: string;
  resumen?: string;
  publicado_en?: string | null;
  fuente?: string | null;
}

export interface IArchivoAdjuntoChat {
  nombre: string;
  extension: string;
  mime_type: string;
  tamano_bytes: number;
  caracteres_extraidos: number;
  truncado: boolean;
}

export interface IMensaje {
  id: number;
  rol: RolMensaje;
  contenido: string;
  estado: EstadoMensaje;
  tokens_prompt: number | null;
  tokens_respuesta: number | null;
  modelo_id: number | null;
  version_agente_id?: number | null;
  fuentes_web?: IFuenteWeb[];
  archivos_adjuntos?: IArchivoAdjuntoChat[];
  creado_en: string | null;
}

/**
 * Mensaje que todavía se está generando: vive solo en memoria hasta que el
 * stream termina y la query de mensajes se invalida.
 */
export interface IMensajeEnCurso {
  contenido: string;
  generando: boolean;
  error: string | null;
}
