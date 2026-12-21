import { useMutation } from "@tanstack/vue-query";
import { loginApi, logoutApi, registroApi, solicitarCodigoApi, verificarCodigoApi } from "@/modules/auth/api/auth";
import { useAuthStore } from "@/stores/auth";
import { useRouter } from "vue-router";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";
import type { IUserInfo } from "@/modules/auth/types/ILoginResponse";

export const useAuth = () => {
  const authStore = useAuthStore();
  const router = useRouter();

  /** Login y registro terminan igual: guardar la sesión y entrar */
  const iniciarSesion = (datos: IUserInfo & { token: string }) => {
    authStore.setToken(datos.token);
    authStore.setUserInfo({
      email: datos.email,
      id_usuario: datos.id_usuario,
      nombre_completo: datos.nombre_completo,
      rol: datos.rol,
      roles: datos.roles ?? [],
      permisos: datos.permisos ?? [],
      allowed_routes: datos.allowed_routes,
    });
    authStore.setAllowedRoutes(datos.allowed_routes ?? []);
    authStore.setPermissions(datos.permisos ?? []);
    router.push("/");
  };

  const loginMutation = useMutation({
    mutationFn: (params: Record<string, unknown>) => loginApi(params),
    onSuccess: (response) => {
      apiMessagesResponsesSuccess(response.message);
      if (response.data) {
        iniciarSesion(response.data);
      }
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });

  /**
   * El registro NO abre sesión ni envía código todavía: la solicitud queda
   * pendiente de aprobación y se le enviará correo cuando se active la cuenta.
   */
  const registroMutation = useMutation({
    mutationFn: registroApi,
    onSuccess: (response) => {
      apiMessagesResponsesSuccess(response.message);
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });

  /** Pide el código al correo; no abre sesión todavía */
  const solicitarCodigoMutation = useMutation({
    mutationFn: (email: string) => solicitarCodigoApi(email),
    onSuccess: (response) => {
      apiMessagesResponsesSuccess(response.message);
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });

  /** Canjea el código; aquí sí empieza la sesión */
  const verificarCodigoMutation = useMutation({
    mutationFn: verificarCodigoApi,
    onSuccess: (response) => {
      apiMessagesResponsesSuccess(response.message);
      if (response.data) {
        iniciarSesion(response.data);
      }
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });

  const logout = async () => {
    // Invalida el token en el backend (lista negra); si falla, igual se cierra la sesión local
    if (authStore.token) {
      try {
        await logoutApi();
      } catch {
        // token ya vencido o inválido: no hay nada que invalidar
      }
    }
    authStore.clearAuthData();
    router.push("/login");
  };

  return {
    loginMutation,
    registroMutation,
    solicitarCodigoMutation,
    verificarCodigoMutation,
    logout,
  };
};
