import type { RouteRecordRaw } from "vue-router";

const routes: RouteRecordRaw[] = [
  {
    path: "/home",
    name: "home",
    meta: { layout: "Dashboard" },
    component: () => import("@/modules/home/views/HomeView.vue"),
  },
];

export default routes;
