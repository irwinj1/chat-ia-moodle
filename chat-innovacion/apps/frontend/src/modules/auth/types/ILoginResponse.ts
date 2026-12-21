import type { IAllowedRoutes } from "@/modules/auth/types/IAllowedRoutes";

export interface IUserInfo {
  email: string;
  id_usuario: number;
  nombre_completo: string;
  rol?: string;
  roles?: string[];
  permisos?: string[];
  allowed_routes: IAllowedRoutes[];
}
