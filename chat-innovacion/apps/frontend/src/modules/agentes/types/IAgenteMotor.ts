export interface IHerramientaCatalogo {
  nombre: string;
  tipo: "lectura" | "escritura" | "sandbox" | "prohibida";
  requiere_aprobacion: boolean;
  descripcion: string;
}

export interface IEjecucionHerramientaPaso {
  id: number;
  aprobacion_id: number | null;
  herramienta_nombre: string;
  tipo_herramienta: string;
  argumentos: Record<string, unknown>;
  resultado: Record<string, unknown> | null;
  estado: "ejecutada" | "bloqueada" | "esperando_aprobacion" | "rechazada" | "error";
  duracion_ms: number;
  codigo_error: string | null;
  created_at: string | null;
}

export interface IAprobacionEjecucion {
  id: number;
  ejecucion_id: number;
  herramienta_nombre: string;
  resumen: string;
  argumentos: Record<string, unknown>;
  estado: "pendiente" | "aprobada" | "rechazada" | "ejecutada" | "fallida";
  motivo_rechazo: string | null;
  resultado: Record<string, unknown> | null;
  resuelto_at: string | null;
  created_at: string | null;
}

export interface IEjecucionAgente {
  id: number;
  conversacion_id: number | null;
  agente_id: number;
  agente_nombre?: string | null;
  version_agente_id: number | null;
  modelo_id: number;
  modelo_nombre?: string | null;
  estado: "pendiente" | "en_ejecucion" | "esperando_aprobacion" | "completada" | "cancelada" | "fallida";
  mensaje_entrada: string;
  respuesta_final: string | null;
  iteraciones: number;
  llamadas_herramienta: number;
  tokens_prompt: number;
  tokens_respuesta: number;
  codigo_error: string | null;
  pasos?: IEjecucionHerramientaPaso[];
  aprobaciones?: IAprobacionEjecucion[];
  created_at: string | null;
}

export interface IArchivoWorkspace {
  id: number;
  agente_id: number | null;
  nombre_original: string;
  mime_type: string;
  tamano_bytes: number;
  sha256: string;
  tiene_texto: boolean;
  created_at: string | null;
}

export interface IMemoriaAgente {
  id: number;
  agente_id: number | null;
  clave: string;
  contenido: string;
  categoria: string;
  updated_at: string | null;
}

export interface IResumenConsumo {
  tokens_hoy: number;
  limite_diario_tokens: number;
  tokens_prompt_total: number;
  tokens_respuesta_total: number;
  ejecuciones_agente_total: number;
  ejecuciones_agente_hoy: number;
}

export interface IEventoAuditoria {
  id: number;
  usuario_id: number | null;
  accion: string;
  recurso_tipo: string;
  recurso_id: string | null;
  metadatos: Record<string, unknown>;
  created_at: string | null;
}
