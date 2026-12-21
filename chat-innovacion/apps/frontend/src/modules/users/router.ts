import type { RouteRecordRaw } from "vue-router";

const routes: RouteRecordRaw[] = [
  {
    path: "/usuarios",
    name: "usuarios",
    meta: { layout: "Dashboard" },
    component: () => import("@/modules/users/views/UsersView.vue"),
  },
];

export default routes;
