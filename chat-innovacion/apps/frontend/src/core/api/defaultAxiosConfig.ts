import axios from "axios";
import { useAuthStore } from "@/stores/auth";

const http = axios.create({
  baseURL: (import.meta as unknown as { env: { VITE_API_URL: string } }).env.VITE_API_URL,
  withCredentials: true,
  headers: {
    "Content-Type": "application/json",
    Accept: "application/json",
  },
});

http.interceptors.request.use((config) => {
  const authStore = useAuthStore();
  if (authStore.token) {
    config.headers.Authorization = `Bearer ${authStore.token}`;
  }
  return config;
});

// Endpoints donde un 401 no significa "sesión vencida": no se intenta refrescar
const ENDPOINTS_SIN_REFRESH = ["/api/auth/login", "/api/auth/refresh", "/api/auth/logout"];

let isRefreshing = false;
let failedQueue: Array<{
  resolve: (_value?: unknown) => void;
  reject: (_reason?: unknown) => void;
}> = [];

const processQueue = (error: unknown, token: string | null = null) => {
  failedQueue.forEach((prom) => {
    if (error) {
      prom.reject(error);
    } else {
      prom.resolve(token);
    }
  });
  failedQueue = [];
};

http.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config;
    const esEndpointSinRefresh = ENDPOINTS_SIN_REFRESH.some((url) => originalRequest?.url?.includes(url));

    if (error.response?.status === 401 && !originalRequest._retry && !esEndpointSinRefresh) {
      if (isRefreshing) {
        return new Promise(function (resolve, reject) {
          failedQueue.push({ resolve, reject });
        })
          .then(() => {
            return http(originalRequest);
          })
          .catch((err) => {
            return Promise.reject(err);
          });
      }

      originalRequest._retry = true;
      isRefreshing = true;

      try {
        // Renueva el JWT vencido enviándolo en el header; el backend devuelve uno nuevo
        const authStore = useAuthStore();
        const { data } = await axios.post(
          `${(import.meta as unknown as { env: { VITE_API_URL: string } }).env.VITE_API_URL}/api/auth/refresh`,
          {},
          { headers: { Accept: "application/json", Authorization: `Bearer ${authStore.token}` } },
        );
        authStore.setToken(data.data.token);

        isRefreshing = false;
        processQueue(null);
        return http(originalRequest);
      } catch (refreshError) {
        isRefreshing = false;
        processQueue(refreshError, null);

        const authStore = useAuthStore();
        authStore.clearAuthData();
        window.location.href = "/login";
        return Promise.reject(refreshError);
      }
    }

    return Promise.reject(error);
  },
);

export default http;
