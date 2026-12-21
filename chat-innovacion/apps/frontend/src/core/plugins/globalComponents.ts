import type { App, Component } from "vue";

export default function registerGlobalComponents(app: App): Promise<void> {
  const components = import.meta.glob("@/shared/components/**/*.vue");
  const componentPromises = Object.keys(components).map((path) =>
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    components[path]().then((module: any) => {
      const componentName = path
        .split("/")
        .pop()
        ?.replace(/\.\w+$/, "") as string;

      if (!app.component(componentName)) {
        app.component(componentName, (module as { default: Component }).default);
      }
    }),
  );

  return Promise.all(componentPromises).then(() => {});
}
