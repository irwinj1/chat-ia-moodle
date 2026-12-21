import type { RouteRecordRaw } from "vue-router";

const routes: RouteRecordRaw[] = [
  {
    path: "/chat",
    name: "chat",
    // Sin el contenedor con padding del layout: el chat llena la pantalla
    meta: { layout: "Dashboard", pantallaCompleta: true },
    component: () => import("@/modules/chat/views/ChatView.vue"),
  },
];

export default routes;
