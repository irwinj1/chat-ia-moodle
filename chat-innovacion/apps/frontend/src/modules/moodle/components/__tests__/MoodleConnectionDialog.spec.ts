import { VueQueryPlugin, QueryClient } from "@tanstack/vue-query";
import { flushPromises, mount } from "@vue/test-utils";
import { createVuetify } from "vuetify";
import * as components from "vuetify/components";
import * as directives from "vuetify/directives";
import { beforeEach, describe, expect, it, vi } from "vitest";
import MoodleConnectionDialog from "@/modules/moodle/components/MoodleConnectionDialog.vue";
import {
  addMoodleConnection,
  approveMoodleCourseOperation,
  createMoodleCourseOperation,
  deleteMoodleConnection,
  fetchMoodleCategories,
  fetchMoodleConnections,
  fetchMoodleInstances,
} from "@/modules/moodle/api/moodle";

vi.mock("@/modules/moodle/api/moodle", () => ({
  addMoodleConnection: vi.fn(),
  approveMoodleCourseOperation: vi.fn(),
  createMoodleCourseOperation: vi.fn(),
  deleteMoodleConnection: vi.fn(),
  fetchMoodleCategories: vi.fn(),
  fetchMoodleConnections: vi.fn(),
  fetchMoodleInstances: vi.fn(),
}));

const vuetify = createVuetify({ components, directives });

const montar = () => {
  Object.defineProperty(window, "ResizeObserver", {
    configurable: true,
    value: class {
      observe(): void {}
      unobserve(): void {}
      disconnect(): void {}
    },
  });

  Object.defineProperty(window, "visualViewport", {
    configurable: true,
    value: {
      width: 1024,
      height: 768,
      offsetLeft: 0,
      offsetTop: 0,
      scale: 1,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    },
  });

  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false }, mutations: { retry: false } },
  });

  return mount(MoodleConnectionDialog, {
    props: { show: true },
    global: { plugins: [vuetify, [VueQueryPlugin, { queryClient }]] },
    attachTo: document.body,
  });
};

describe("MoodleConnectionDialog", () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.mocked(fetchMoodleInstances).mockResolvedValue([{ key: "principal", name: "Moodle institucional" }]);
    vi.mocked(fetchMoodleConnections).mockResolvedValue([]);
    vi.mocked(fetchMoodleCategories).mockResolvedValue([]);
    vi.mocked(createMoodleCourseOperation).mockResolvedValue({
      message: "prepared",
      data: {
        id: 9,
        instance_key: "principal",
        type: "create_course",
        status: "pending",
        plan: { fullname: "Innovación 101", shortname: "INNO101", categoryid: 3, summary: "", format: "topics", visible: true },
        result: null,
        approved_at: null,
        error_code: null,
      },
    });
    vi.mocked(approveMoodleCourseOperation).mockResolvedValue({
      message: "completed",
      data: {
        id: 9,
        instance_key: "principal",
        type: "create_course",
        status: "completed",
        plan: { fullname: "Innovación 101", shortname: "INNO101", categoryid: 3, summary: "", format: "topics", visible: true },
        result: { id: 101, shortname: "INNO101", fullname: "Innovación 101", categoryid: 3 },
        approved_at: null,
        error_code: null,
      },
    });
    vi.mocked(addMoodleConnection).mockResolvedValue({ data: {
      id: 2,
      instance_key: "principal",
      moodle_user_id: 41,
      username: "docente.demo",
      fullname: "Docente Demo",
      status: "active",
      last_validated_at: null,
    } });
    vi.mocked(deleteMoodleConnection).mockResolvedValue();
  });

  it("muestra el formulario de conexión cuando está abierto", async () => {
    const wrapper = montar();
    await flushPromises();

    expect(document.body.textContent).toContain("Conexión a Moodle");
    expect(document.body.textContent).toContain("Moodle institucional");

    wrapper.unmount();
  });

  it("envía la clave y el token al backend y limpia el token tras validar", async () => {
    const wrapper = montar();
    await flushPromises();

    const tokenInput = document.body.querySelector<HTMLInputElement>('input[type="password"]');
    expect(tokenInput).not.toBeNull();
    tokenInput!.value = "token-temporal";
    tokenInput!.dispatchEvent(new Event("input", { bubbles: true }));
    await flushPromises();

    const connectButton = Array.from(document.body.querySelectorAll("button")).find((button) =>
      button.textContent?.includes("Conectar y validar"),
    );
    expect(connectButton).toBeDefined();
    connectButton!.click();
    await flushPromises();

    expect(addMoodleConnection).toHaveBeenCalled();
    expect(vi.mocked(addMoodleConnection).mock.calls[0]?.[0]).toEqual({
      instance_key: "principal",
      token: "token-temporal",
    });
    expect(document.body.querySelector<HTMLInputElement>('input[type="password"]')?.value).toBe("");

    wrapper.unmount();
  });

  it("prepara y confirma la creación de un curso con categoría visible al docente", async () => {
    vi.mocked(fetchMoodleConnections).mockResolvedValue([{
      id: 1,
      instance_key: "principal",
      moodle_user_id: 41,
      username: "docente.demo",
      fullname: "Docente Demo",
      status: "active",
      last_validated_at: null,
    }]);
    vi.mocked(fetchMoodleCategories).mockResolvedValue([{ id: 3, name: "Innovación", parent: 0, idnumber: null }]);

    const wrapper = montar();
    await flushPromises();

    expect(document.body.textContent).toContain("Preparar creación de curso");
    expect(document.body.textContent).toContain("Innovación");

    const llenar = (selector: string, valor: string) => {
      const input = document.body.querySelector<HTMLInputElement>(selector);
      expect(input).not.toBeNull();
      input!.value = valor;
      input!.dispatchEvent(new Event("input", { bubbles: true }));
    };
    llenar('input[aria-label="Nombre del curso"]', "Innovación 101");
    llenar('input[aria-label="Código corto"]', "INNO101");
    await flushPromises();

    const preparar = Array.from(document.body.querySelectorAll("button")).find((button) =>
      button.textContent?.includes("Preparar creación"),
    );
    expect(preparar).toBeDefined();
    preparar!.click();
    await flushPromises();

    expect(createMoodleCourseOperation).toHaveBeenCalled();
    expect(vi.mocked(createMoodleCourseOperation).mock.calls[0]?.[0]).toMatchObject({
      instance_key: "principal",
      fullname: "Innovación 101",
      shortname: "INNO101",
      category_id: 3,
    });

    const confirmar = Array.from(document.body.querySelectorAll("button")).find((button) =>
      button.textContent?.includes("Confirmar creación"),
    );
    expect(confirmar).toBeDefined();
    confirmar!.click();
    await flushPromises();

    expect(approveMoodleCourseOperation).toHaveBeenCalled();
    expect(vi.mocked(approveMoodleCourseOperation).mock.calls[0]?.[0]).toBe(9);
    expect(document.body.textContent).toContain("Curso creado en Moodle");

    wrapper.unmount();
  });
});
