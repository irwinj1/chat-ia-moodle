import type { IModeloIa } from "@/modules/chat/types/IModeloIa";

/** Modelos que un usuario tiene asignados, para la pantalla de configuración */
export interface IAsignacionModelos {
  usuario_id: number;
  modelos: IModeloIa[];
}
