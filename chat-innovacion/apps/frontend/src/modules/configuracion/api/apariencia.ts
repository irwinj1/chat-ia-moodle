import http from "@/core/api/defaultAxiosConfig";

export interface IAparienciaSistema {
  nombre_plataforma: string;
  nombre_institucion: string;
  login_panel_titulo: string;
  login_panel_subtitulo: string;
  login_form_titulo: string;
  login_form_subtitulo: string;
  login_boton_texto: string;
  registro_form_titulo: string;
  registro_form_subtitulo: string;
  logo_principal_url: string | null;
  login_imagen_url: string | null;
  actualizado_en: string | null;
}

export const APARIENCIA_DEFAULT: IAparienciaSistema = {
  nombre_plataforma: "Asistente Institucional",
  nombre_institucion: "Institución Educativa",
  login_panel_titulo: "Plataforma de Asistentes IA",
  login_panel_subtitulo: "Asistentes de inteligencia artificial para tu comunidad académica.",
  login_form_titulo: "Entra con tu correo",
  login_form_subtitulo: "Te enviamos un código de 6 caracteres. No necesitas contraseña.",
  login_boton_texto: "Enviarme el código",
  registro_form_titulo: "Solicita tu cuenta",
  registro_form_subtitulo:
    "Tu solicitud pasará a revisión para asignarte roles y permisos. Te avisaremos por correo cuando esté activa.",
  logo_principal_url: null,
  login_imagen_url: null,
  actualizado_en: null,
};

export const resolverUrlImagen = (rutaRelativa: string | null): string | null => {
  if (!rutaRelativa) return null;
  if (/^https?:\/\//i.test(rutaRelativa)) return rutaRelativa;
  const base = ((import.meta as unknown as { env: { VITE_API_URL?: string } }).env.VITE_API_URL ?? "").replace(
    /\/+$/,
    "",
  );
  return `${base}${rutaRelativa.startsWith("/") ? "" : "/"}${rutaRelativa}`;
};

export const fetchAparienciaSistema = async (): Promise<{ data: IAparienciaSistema }> => {
  const response = await http.get<{ data: IAparienciaSistema }>("/api/sistema/apariencia");
  return response.data;
};

export const actualizarAparienciaSistema = async (
  formData: FormData,
): Promise<{ message: string; data: IAparienciaSistema }> => {
  const response = await http.post<{ message: string; data: IAparienciaSistema }>("/api/sistema/apariencia", formData, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return response.data;
};
