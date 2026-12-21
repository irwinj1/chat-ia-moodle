import { createRouter, createWebHistory } from "vue-router";
import type { RouteRecordRaw } from "vue-router";
import usersRoutes from "@/modules/users/router";
import homeRoutes from "@/modules/home/router";
import authRoutes from "@/modules/auth/router";
import chatRoutes from "@/modules/chat/router";
import configuracionRoutes from "@/modules/configuracion/router";
import { useAuthStore } from "@/stores/auth";
import type { IAllowedRoutes } from "@/modules/auth/types/IAllowedRoutes";

const routes: RouteRecordRaw[] = [
  // El chat es la pantalla principal de la plataforma
  { path: "/", redirect: { name: "chat" } },
  ...authRoutes,
  ...homeRoutes,
  ...usersRoutes,
  ...chatRoutes,
  ...configuracionRoutes,
  {
    path: "/:pathMatch(.*)*",
    name: "NotFound",
    component: () => import("@/modules/auth/views/NotFoundView.vue"),
    meta: { layout: "Default" },
  },
];

const router = createRouter({
  history: createWebHistory((import.meta as unknown as { env: { BASE_URL: string } }).env.BASE_URL),
  routes,
  scrollBehavior(to, from, savedPosition) {
    return savedPosition || { top: 0, behavior: "smooth" };
  },
});

router.beforeEach((to) => {
  const authStore = useAuthStore();
  const token = authStore.token;
  const allowedRoutes = authStore.allowedRoutes;

  // Sin sesión solo se puede entrar (por cualquiera de las dos puertas) o
  // crear una cuenta
  const publicRoutes = ["login", "login-admin", "registro"];

  if (!token && !publicRoutes.includes(to.name as string)) {
    return { name: "login" };
  }

  if (token && publicRoutes.includes(to.name as string)) {
    return "/";
  }

  if (to.meta.bypassPermissions) {
    return true;
  }

  if (token && allowedRoutes.length > 0 && to.name !== "NotFound") {
    const isAllowed = allowedRoutes.some((route: IAllowedRoutes) => {
      if (route.rutas_hijas?.length) {
        return route.rutas_hijas.some((child: IAllowedRoutes) => child.nombre_uri === to.name);
      }
      return route.nombre_uri === to.name;
    });

    if (!isAllowed && (to.meta.layout === "Dashboard" || to.meta.layout === "Default")) {
      return { name: "NotFound" };
    }
  }
});

export default router;
