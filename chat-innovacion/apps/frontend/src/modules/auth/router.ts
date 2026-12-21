import type { RouteRecordRaw } from "vue-router";

const routes: RouteRecordRaw[] = [
  // Entrada de usuario: correo y código, sin contraseña
  {
    path: "/login",
    name: "login",
    component: () => import("@/modules/auth/views/LoginView.vue"),
    meta: {
      layout: "Default",
    },
  },
  // Entrada de administración: correo y contraseña. El backend rechaza aquí
  // a quien no sea ADMIN; esta ruta aparte solo evita que lo intente.
  {
    path: "/acceso-admin",
    name: "login-admin",
    component: () => import("@/modules/auth/views/LoginAdminView.vue"),
    meta: {
      layout: "Default",
    },
  },
  {
    path: "/registro",
    name: "registro",
    component: () => import("@/modules/auth/views/RegistroView.vue"),
    meta: {
      layout: "Default",
    },
  },
];

export default routes;
