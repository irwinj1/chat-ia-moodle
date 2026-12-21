import { describe, expect, it, vi, beforeEach } from "vitest";
import { createPinia, setActivePinia } from "pinia";
import { consumirStreamDeChat } from "@/modules/chat/api/stream";

describe("consumirStreamDeChat", () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.restoreAllMocks();
  });

  it("envía buscar_web y procesa eventos estado, fuentes, fragmento y fin", async () => {
    const ssePayload = [
      'event: inicio\ndata: {"mensaje_id":10}\n\n',
      'event: estado\ndata: {"fase":"buscando_web","mensaje":"Buscando información actualizada en internet…"}\n\n',
      'event: fuentes\ndata: {"fuentes":[{"titulo":"Laravel 13","url":"https://laravel.com/docs/13.x"}],"error":false}\n\n',
      'event: fragmento\ndata: {"texto":"La última versión es Laravel 13."}\n\n',
      'event: fin\ndata: {"mensaje_id":10,"tokens_prompt":20,"tokens_respuesta":10,"fuentes_web":[{"titulo":"Laravel 13","url":"https://laravel.com/docs/13.x"}]}\n\n',
    ].join("");

    const encoder = new TextEncoder();
    const stream = new ReadableStream<Uint8Array>({
      start(controller) {
        controller.enqueue(encoder.encode(ssePayload));
        controller.close();
      },
    });

    const fetchMock = vi.fn().mockResolvedValue(new Response(stream, { status: 200 }));
    vi.stubGlobal("fetch", fetchMock);

    const onInicio = vi.fn();
    const onEstado = vi.fn();
    const onFuentes = vi.fn();
    const onFragmento = vi.fn();
    const onFin = vi.fn();
    const onError = vi.fn();

    consumirStreamDeChat(
      7,
      "¿Cuál es la última versión de Laravel?",
      { onInicio, onEstado, onFuentes, onFragmento, onFin, onError },
      true,
    );

    await vi.waitFor(() => {
      expect(onFin).toHaveBeenCalledTimes(1);
    });

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const [, init] = fetchMock.mock.calls[0];
    expect(JSON.parse(String(init.body))).toEqual({
      contenido: "¿Cuál es la última versión de Laravel?",
      buscar_web: true,
    });

    expect(onInicio).toHaveBeenCalledWith(10);
    expect(onEstado).toHaveBeenCalledWith({
      fase: "buscando_web",
      mensaje: "Buscando información actualizada en internet…",
    });
    expect(onFuentes).toHaveBeenCalledWith({
      fuentes: [{ titulo: "Laravel 13", url: "https://laravel.com/docs/13.x" }],
      error: false,
    });
    expect(onFragmento).toHaveBeenCalledWith("La última versión es Laravel 13.");
    expect(onError).not.toHaveBeenCalled();
  });
});
