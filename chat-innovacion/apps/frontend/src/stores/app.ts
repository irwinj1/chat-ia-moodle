import { defineStore } from "pinia";

export const useAppStore = defineStore("app", {
  state: () => ({
    rail: false,
    alert: {
      show: false,
      type: "warning",
      message: "",
    },
  }),
  actions: {
    toggleRail() {
      this.rail = !this.rail;
    },
    showAlert(type: "success" | "error" | "info" | "warning", message: string) {
      this.alert.type = type;
      this.alert.message = message;
      this.alert.show = true;
    },
  },
});
