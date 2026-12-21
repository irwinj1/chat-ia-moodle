import { beforeEach, describe, expect, it, vi } from "vitest";
import http from "@/core/api/defaultAxiosConfig";
import {
  aprobarAccionAgente,
  cancelarEjecucionAgente,
  ejecutarAgente,
  fetchAprobaciones,
  fetchHerramientas,
  fetchMiConsumo,
  guardarMemoriaAgente,
} from "@/modules/agentes/api/motorAgente";

vi.mock("@/core/api/defaultAxiosConfig", () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    delete: vi.fn(),
  },
}));

describe("motorAgente API", () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it("consulta el catálogo de herramientas y mi consumo", async () => {
    vi.mocked(http.get).mockResolvedValueOnce({ data: { data: [{ nombre: "moodle_get_courses" }] } });
    vi.mocked(http.get).mockResolvedValueOnce({ data: { data: { tokens_hoy: 120 } } });

    const herramientas = await fetchHerramientas();
    const consumo = await fetchMiConsumo();

    expect(http.get).toHaveBeenCalledWith("/api/herramientas");
    expect(http.get).toHaveBeenCalledWith("/api/consumo/mio");
    expect(herramientas[0].nombre).toBe("moodle_get_courses");
    expect(consumo.tokens_hoy).toBe(120);
  });

  it("ejecuta, cancela y aprueba acciones del motor de agentes", async () => {
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 9, estado: "esperando_aprobacion" } } });
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 4, estado: "ejecutada" } } });
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 9, estado: "cancelada" } } });
    vi.mocked(http.get).mockResolvedValueOnce({ data: { data: [] } });
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 1, clave: "k" } } });

    const ej = await ejecutarAgente({ agente_id: 1, modelo_id: 2, mensaje: "Hola" });
    const ap = await aprobarAccionAgente(4);
    const ca = await cancelarEjecucionAgente(9);
    await fetchAprobaciones("pendiente");
    const me = await guardarMemoriaAgente({ clave: "k", contenido: "v" });

    expect(ej.estado).toBe("esperando_aprobacion");
    expect(ap.estado).toBe("ejecutada");
    expect(ca.estado).toBe("cancelada");
    expect(me.clave).toBe("k");
  });
});
