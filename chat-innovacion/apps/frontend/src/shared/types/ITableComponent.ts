export interface Header {
  title: string;
  key: string;
  align?: "start" | "center" | "end";
  sortable?: boolean;
  width?: string;
  minWidth?: string;
  maxWidth?: string;
  truncate?: boolean;
}

/**
 * Fila genérica para tablas armadas a mano (datos sueltos sin interfaz propia).
 * No hace falta extenderla: `AppDataTable` es genérico y acepta cualquier interfaz.
 */
export interface Item {
  [key: string]: string | number | boolean | null | undefined | string[] | number[] | { [key: string]: string }[];
}
