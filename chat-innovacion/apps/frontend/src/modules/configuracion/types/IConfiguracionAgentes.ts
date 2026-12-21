export interface IArchivoComportamiento {
  nombre: string;
  tipo: "md" | "json" | "txt";
  contenido: string;
}

export interface IGrupoResumen {
  id: number;
  nombre: string;
  slug: string;
  activo: boolean;
}

export interface IGrupo extends IGrupoResumen {
  descripcion: string | null;
  agentes_count: number;
  usuarios_count: number;
  agente_ids?: number[];
  usuario_ids?: number[];
}

export interface IAgenteAdmin {
  id: number;
  external_id: string | null;
  nombre: string;
  descripcion: string;
  prompt_sistema: string;
  modelo_id: number | null;
  temperatura: number;
  max_tokens: number | null;
  herramientas: string[];
  archivos: Array<string | IArchivoComportamiento>;
  version_activa: number | null;
  activo: boolean;
  grupos?: IGrupoResumen[];
}

export interface IAgenteVersion {
  id: number;
  agente_id: number;
  version: number;
  nombre: string;
  descripcion: string;
  prompt_sistema: string;
  modelo_id: number | null;
  modelo_origen: string | null;
  temperatura: number;
  max_tokens: number | null;
  herramientas: string[];
  archivos: Array<string | IArchivoComportamiento>;
  creado_por: number | null;
  publicado_at: string | null;
}

export interface IResultadoImportacionAgentes {
  status: "applied" | "dry_run";
  counts: {
    to_create: number;
    new_version: number;
  };
  agents: Array<{
    external_id: string | null;
    nombre: string;
    descripcion: string;
    action: "to_create" | "new_version";
    herramientas: string[];
    archivos_count: number;
    agente_id?: number;
    version?: number;
    activo?: boolean;
  }>;
}
