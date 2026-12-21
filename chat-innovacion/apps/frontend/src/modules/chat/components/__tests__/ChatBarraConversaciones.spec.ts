import { describe, expect, it } from "vitest";
import { mount } from "@vue/test-utils";
import { createVuetify } from "vuetify";
import * as components from "vuetify/components";
import * as directives from "vuetify/directives";
import ChatBarraConversaciones from "@/modules/chat/components/ChatBarraConversaciones.vue";

const vuetify = createVuetify({ components, directives });

const montar = () =>
  mount(ChatBarraConversaciones, {
    props: { conversaciones: [], seleccionada: null, cargando: false },
    global: { plugins: [vuetify] },
  });

describe("ChatBarraConversaciones: Moodle", () => {
  it("ofrece acceso a la conexión individual de Moodle", () => {
    expect(montar().text()).toContain("Conectar Moodle");
  });

  it("emite gestionar-moodle al abrir la configuración", async () => {
    const wrapper = montar();

    await wrapper.get("button.boton-moodle").trigger("click");

    expect(wrapper.emitted("gestionar-moodle")).toHaveLength(1);
  });
});
