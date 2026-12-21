import type { App } from "vue";

export function registerLayouts(app: App<Element>) {
  const layouts = import.meta.glob("@/core/layouts/*.vue", { eager: true });
  Object.entries(layouts).forEach(([, layout]) => {
    const component = layout as { default: { name: string } };
    if (component.default && component.default.name) {
      app.component(component.default.name, component.default);
    }
  });
}
