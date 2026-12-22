import "vuetify/styles";
import { createVuetify } from "vuetify";
import * as components from "vuetify/components";
import * as directives from "vuetify/directives";
import { aliases, mdi } from "vuetify/iconsets/mdi";
import "@mdi/font/css/materialdesignicons.css";
import { es } from "vuetify/locale";
import { VMaskInput } from "vuetify/labs/VMaskInput";
import { lightTheme, darkTheme } from "@/core/plugins/tema";

import { h } from "vue";

const vuetify = createVuetify({
  components: {
    ...components,
    VMaskInput,
  },
  directives,
  theme: {
    // El tema que se aplique al arrancar lo decide el store, que lee la
    // preferencia guardada o la del sistema
    defaultTheme: "lightTheme",
    themes: {
      lightTheme,
      darkTheme,
    },
  },
  /*
   * Campos con el aspecto de `.campo` de HubGOES: relleno suave, sin marco
   * duro y con esquinas redondeadas. El `outlined` de Vuetify dibuja un
   * rectángulo de radio 4px con la etiqueta flotante recortando su borde
   * superior, que es justo lo que se veía mal en el login.
   *
   * El redondeo y el color van en `estilos.css`, porque `rounded` no llega
   * a todas las variantes.
   */
  defaults: {
    VTextField: { variant: "solo-filled", flat: true, density: "comfortable" },
    VTextarea: { variant: "solo-filled", flat: true, density: "comfortable" },
    VSelect: { variant: "solo-filled", flat: true, density: "comfortable" },
    VAutocomplete: { variant: "solo-filled", flat: true, density: "comfortable" },
    VCombobox: { variant: "solo-filled", flat: true, density: "comfortable" },
    VFileInput: { variant: "solo-filled", flat: true, density: "comfortable" },
  },
  icons: {
    defaultSet: "mdi",
    aliases,
    sets: {
      mdi,
      md: {
        component: (props) => h("span", { class: "material-symbols-outlined" }, (props.icon as string) ?? ""),
      },
    },
  },
  locale: {
    locale: "es",
    fallback: "en",
    messages: { es },
  },
});

export default vuetify;
