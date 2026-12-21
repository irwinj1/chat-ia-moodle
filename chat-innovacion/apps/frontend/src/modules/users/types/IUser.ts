export interface IRolResumen {
  id: number;
  codigo: string;
  nombre: string;
  activo: boolean;
}

export interface IPermisoItem {
  id: number;
  codigo: string;
  nombre: string;
  modulo: string;
  descripcion?: string | null;
}

export interface IRolDetalle {
  id: number;
  codigo: string;
  nombre: string;
  descripcion: string | null;
  es_sistema: boolean;
  activo: boolean;
  usuarios_count: number;
  permisos: IPermisoItem[];
}

export type EstadoRegistro = "pendiente" | "aprobado" | "rechazado";

export interface IUser {
  id: number;
  nombre: string;
  email: string;
  rol: "ADMIN" | "USUARIO";
  activo: boolean;
  estado_registro: EstadoRegistro;
  aprobado_at?: string | null;
  motivo_rechazo?: string | null;
  creado_en?: string | null;
  roles?: IRolResumen[];
  permisos_directos?: IPermisoItem[];
}

export interface IAprobarSolicitudPayload {
  rol_ids: number[];
  permiso_ids?: number[];
  modelo_ids?: number[];
  grupo_ids?: number[];
  virtual_key?: string | null;
}
