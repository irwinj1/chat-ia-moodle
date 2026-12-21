export interface IConversacion {
  id: number;
  titulo: string;
  /** null = chat general, sin asistente especializado */
  agente_id: number | null;
  agente_nombre?: string;
  modelo_id: number;
  modelo_nombre?: string;
  archivada: boolean;
  actualizada_en: string | null;
}
