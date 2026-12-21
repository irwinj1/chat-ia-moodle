import { describe, it, expect, vi, beforeEach } from "vitest";
import http from "@/core/api/defaultAxiosConfig";
import {
  asignarAgentesAGrupo,
  asignarUsuariosAGrupo,
  crearAgente,
  crearGrupo,
  fetchCatalogoAgentes,
  fetchGrupos,
  importarAgentes,
} from "@/modules/configuracion/api/configuracionAgentes";

vi.mock("@/core/api/defaultAxiosConfig", () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
  },
}));

describe("configuracionAgentes API", () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it("consulta catálogo de agentes y grupos", async () => {
    vi.mocked(http.get).mockResolvedValueOnce({ data: { data: [{ id: 1, nombre: "Docente" }] } });
    vi.mocked(http.get).mockResolvedValueOnce({ data: { data: [{ id: 2, nombre: "Docentes" }] } });

    const agentes = await fetchCatalogoAgentes();
    const grupos = await fetchGrupos();

    expect(http.get).toHaveBeenCalledWith("/api/agentes/catalogo");
    expect(http.get).toHaveBeenCalledWith("/api/grupos");
    expect(agentes).toHaveLength(1);
    expect(grupos).toHaveLength(1);
  });

  it("crea agente con archivos .md/.json y lo importa", async () => {
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 5, nombre: "Tutor" } } });
    vi.mocked(http.post).mockResolvedValueOnce({
      data: { data: { status: "applied", counts: { to_create: 1, new_version: 0 }, agents: [] } },
    });

    await crearAgente({
      nombre: "Tutor",
      descripcion: "Desc",
      prompt_sistema: "Prompt",
      archivos: [{ nombre: "guia.md", tipo: "md", contenido: "# Guia" }],
      grupo_ids: [1],
    });
    await importarAgentes({ formato: "md", contenido: "# Tutor", aplicar: true, activar: true, grupo_ids: [1] });

    expect(http.post).toHaveBeenCalledWith("/api/agentes", expect.objectContaining({ nombre: "Tutor" }));
    expect(http.post).toHaveBeenCalledWith("/api/agentes/importar", expect.objectContaining({ formato: "md" }));
  });

  it("crea grupos y asigna agentes y usuarios", async () => {
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 3, nombre: "Estudiantes" } } });
    vi.mocked(http.put).mockResolvedValue({ data: { data: { id: 3, nombre: "Estudiantes" } } });

    await crearGrupo({ nombre: "Estudiantes" });
    await asignarAgentesAGrupo(3, [10, 11]);
    await asignarUsuariosAGrupo(3, [20]);

    expect(http.post).toHaveBeenCalledWith("/api/grupos", { nombre: "Estudiantes" });
    expect(http.put).toHaveBeenCalledWith("/api/grupos/3/agentes", { agente_ids: [10, 11] });
    expect(http.put).toHaveBeenCalledWith("/api/grupos/3/usuarios", { usuario_ids: [20] });
  });
});
