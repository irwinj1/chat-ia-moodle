import { describe, it, expect } from "vitest";
import { mount } from "@vue/test-utils";
import { createVuetify } from "vuetify";
import * as components from "vuetify/components";
import * as directives from "vuetify/directives";
import ChatSelectores from "@/modules/chat/components/ChatSelectores.vue";
import type { IModeloIa } from "@/modules/chat/types/IModeloIa";

const vuetify = createVuetify({ components, directives });

const modelo = (id: number, nombre: string): IModeloIa => ({
  id,
  nombre,
  clave_modelo: `vertex/${nombre}`,
  descripcion: null,
  ventana_contexto: null,
  activo: true,
});

const montar = (props: Record<string, unknown>) =>
  mount(ChatSelectores, {
    props,
    global: { plugins: [vuetify] },
  });

describe("ChatSelectores", () => {
  it("muestra el nombre del modelo elegido", () => {
    const html = montar({ modelos: [modelo(36, "gemini-4-neon")], modeloId: 36 }).html();

    expect(html).toContain("gemini-4-neon");
  });

  /**
   * El defecto real: al abrir una conversación vieja cuyo modelo ya no está
   * en /api/modelos (deshabilitado o desasignado), un v-select cuyo
   * model-value no figura entre sus items pinta el valor crudo. En pantalla
   * aparecía "36" donde debía ir el nombre.
   */
  it("no muestra el id crudo cuando el modelo ya no está disponible", () => {
    const html = montar({
      modelos: [modelo(12, "gemini-4-argon")],
      modeloId: 36,
      modeloConversacion: { id: 36, nombre: "gemini-4-neon" },
    }).html();

    expect(html).toContain("gemini-4-neon");
    expect(html).toContain("no disponible");
  });

  it("avisa de que ese modelo ya no se puede usar", () => {
    const html = montar({
      modelos: [modelo(12, "gemini-4-argon")],
      modeloId: 36,
      modeloConversacion: { id: 36, nombre: "gemini-4-neon" },
    }).html();

    expect(html).toContain("ya no está disponible");
  });

  it("sin nombre conocido lo llama modelo retirado, nunca por su id", () => {
    const html = montar({ modelos: [], modeloId: 36 }).html();

    expect(html).toContain("Modelo retirado");
  });

  it("no avisa de nada cuando el modelo elegido sí está disponible", () => {
    const html = montar({ modelos: [modelo(36, "gemini-4-neon")], modeloId: 36 }).html();

    expect(html).not.toContain("no disponible");
  });

  it("avisa cuando el usuario no tiene modelos asignados", () => {
    const html = montar({ modelos: [], modeloId: null }).html();

    expect(html).toContain("No tienes modelos asignados");
  });

  it("muestra el selector de asistente cuando el usuario tiene agentes permitidos", () => {
    const html = montar({
      modelos: [modelo(1, "gemini")],
      modeloId: 1,
      agentes: [{ id: 10, nombre: "Tutor de estudio", descripcion: "Ayuda a estudiar", modelo_id: null, temperatura: 0.5 }],
      agenteId: 10,
    }).html();

    expect(html).toContain("Asistente");
    expect(html).toContain("Tutor de estudio");
  });

  it("oculta el selector de asistente cuando no hay agentes disponibles", () => {
    const html = montar({
      modelos: [modelo(1, "gemini")],
      modeloId: 1,
      agentes: [],
      agenteId: null,
    }).html();

    expect(html).not.toContain("Asistente especializado");
  });
});
