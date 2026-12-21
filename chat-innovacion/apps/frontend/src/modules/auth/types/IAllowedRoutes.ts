export interface IAllowedRoutes {
  uri: string;
  nombre_uri: string;
  icono: string;
  nombre: string;
  mostrar: boolean;
  rutas_hijas: IAllowedRoutes[];
}
