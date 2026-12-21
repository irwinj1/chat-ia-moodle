import { beforeEach, describe, expect, it, vi } from "vitest";
import http from "@/core/api/defaultAxiosConfig";
import {
  addMoodleConnection,
  approveMoodleCourseOperation,
  createMoodleCourseOperation,
  deleteMoodleConnection,
  fetchMoodleCategories,
  fetchMoodleInstances,
} from "@/modules/moodle/api/moodle";

vi.mock("@/core/api/defaultAxiosConfig", () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    delete: vi.fn(),
  },
}));

describe("API de conexión Moodle", () => {
  beforeEach(() => vi.clearAllMocks());

  it("consulta instancias autorizadas sin obtener sus URL", async () => {
    vi.mocked(http.get).mockResolvedValue({ data: { data: [{ key: "principal", name: "principal" }] } });

    await expect(fetchMoodleInstances()).resolves.toEqual([{ key: "principal", name: "principal" }]);
    expect(http.get).toHaveBeenCalledWith("/api/moodle/instances");
  });

  it("crea una conexión enviando el token solo al backend autenticado", async () => {
    const payload = { instance_key: "principal", token: "token-temporal" };
    vi.mocked(http.post).mockResolvedValue({ data: { data: { id: 7, status: "active" } } });

    await expect(addMoodleConnection(payload)).resolves.toEqual({ data: { id: 7, status: "active" } });
    expect(http.post).toHaveBeenCalledWith("/api/moodle/connections", payload);
  });

  it("revoca la conexión por su clave de instancia", async () => {
    vi.mocked(http.delete).mockResolvedValue({ data: { message: "revocada" } });

    await deleteMoodleConnection("principal");

    expect(http.delete).toHaveBeenCalledWith("/api/moodle/connections/principal");
  });

  it("escapa la clave de instancia al construir la ruta de revocación", async () => {
    vi.mocked(http.delete).mockResolvedValue({ data: {} });

    await deleteMoodleConnection("a/b");

    expect(http.delete).toHaveBeenCalledWith("/api/moodle/connections/a%2Fb");
  });

  it("consulta categorías del usuario en la instancia seleccionada", async () => {
    const categorias = [{ id: 3, name: "Innovación", parent: 0, idnumber: null }];
    vi.mocked(http.get).mockResolvedValue({ data: { data: categorias } });

    await expect(fetchMoodleCategories("principal")).resolves.toEqual(categorias);
    expect(http.get).toHaveBeenCalledWith("/api/moodle/categories", { params: { instance_key: "principal" } });
  });

  it("solicita un plan de curso y después confirma la operación por id", async () => {
    const payload = { instance_key: "principal", fullname: "Innovación 101", shortname: "INNO101", category_id: 3 };
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 9, status: "pending" } } });
    vi.mocked(http.post).mockResolvedValueOnce({ data: { data: { id: 9, status: "completed" } } });

    await expect(createMoodleCourseOperation(payload)).resolves.toEqual({ data: { id: 9, status: "pending" } });
    await expect(approveMoodleCourseOperation(9)).resolves.toEqual({ data: { id: 9, status: "completed" } });

    expect(http.post).toHaveBeenNthCalledWith(1, "/api/moodle/course-operations", payload);
    expect(http.post).toHaveBeenNthCalledWith(2, "/api/moodle/course-operations/9/approve");
  });
});
