import { defineStore } from "pinia";
import type { IAllowedRoutes } from "@/modules/auth/types/IAllowedRoutes";
import type { IUserInfo } from "@/modules/auth/types/ILoginResponse";

export const useAuthStore = defineStore("auth", {
  state: () => ({
    token: null as string | null,
    userInfo: null as IUserInfo | null,
    allowedRoutes: [] as IAllowedRoutes[],
    permissions: [] as string[],
  }),
  actions: {
    setToken(token: string | null) {
      this.token = token;
    },
    clearAuthData() {
      this.token = null;
      this.userInfo = null;
      this.allowedRoutes = [];
      this.permissions = [];
    },
    setUserInfo(data: IUserInfo) {
      this.userInfo = data;
    },
    setAllowedRoutes(routes: IAllowedRoutes[]) {
      this.allowedRoutes = routes;
    },
    setPermissions(permissions: string[]) {
      this.permissions = permissions;
    },
  },
  getters: {
    menuRoutes: (state) => state.allowedRoutes.filter((route: IAllowedRoutes) => route.mostrar),
    hasPermission:
      (state) =>
      (permission: string): boolean =>
        state.permissions.includes(permission),
  },
  persist: {
    key: "auth",
    pick: ["token", "allowedRoutes", "userInfo", "permissions"],
  },
});
