import type { RouteRecordRaw } from "vue-router";

const routes: RouteRecordRaw[] = [
  {
    path: "/configuracion",
    name: "configuracion",
    meta: { layout: "Dashboard" },
    component: () => import("@/modules/configuracion/views/ConfiguracionView.vue"),
  },
];

export default routes;
