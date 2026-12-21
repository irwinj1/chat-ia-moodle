import "leaflet/dist/leaflet.css";

import { createApp } from "vue";
import { createPinia } from "pinia";
import piniaPluginPersistedstate from "pinia-plugin-persistedstate";
import { VueQueryPlugin, vueQueryPluginOptions } from "@/core/plugins/vueQueryClient";
import vuetify from "@/core/plugins/vuetify";
// Después de vuetify a propósito: sus estilos se cargan en ese import y
// estas reglas deben poder ganarle por orden de aparición.
import "@/assets/estilos.css";
import registerGlobalComponents from "@/core/plugins/globalComponents";
import router from "@/core/router";
import { registerLayouts } from "@/core/layouts/register";
import App from "@/App.vue";

const pinia = createPinia();
pinia.use(piniaPluginPersistedstate);

const app = createApp(App);

app.use(pinia);
app.use(router);
app.use(VueQueryPlugin, vueQueryPluginOptions);
app.use(vuetify);

await registerGlobalComponents(app);
registerLayouts(app);

app.mount("#app");

if (import.meta.hot) {
  import.meta.hot.dispose(() => app.unmount());
}
