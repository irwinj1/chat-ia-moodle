<?php

namespace App\Http\Controllers\Api\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\IndexConversacionRequest;
use App\Http\Requests\Chat\StoreConversacionRequest;
use App\Http\Requests\Chat\StoreMensajeRequest;
use App\Http\Requests\Chat\UpdateConversacionRequest;
use App\Http\Resources\Chat\ConversacionResource;
use App\Http\Resources\Chat\MensajeResource;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\StreamedEvent;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chatService
    ) {}

    public function index(IndexConversacionRequest $request): JsonResponse
    {
        $result = $this->chatService->paginarConversaciones(
            usuarioId: $this->usuarioId($request),
            page: (int) $request->validated('page', 1),
            perPage: (int) $request->validated('per_page', 20),
        );

        return response()->json([
            'data'  => ConversacionResource::collection($result['data']),
            'total' => $result['total'],
        ]);
    }

    public function store(StoreConversacionRequest $request): JsonResponse
    {
        $agenteId = $request->validated('agente_id');

        $conversacion = $this->chatService->crearConversacion(
            usuarioId: $this->usuarioId($request),
            agenteId: $agenteId !== null ? (int) $agenteId : null,
            modeloId: (int) $request->validated('modelo_id'),
            titulo: $request->validated('titulo'),
        );

        return response()->json([
            'message' => 'Conversación creada correctamente.',
            'data'    => new ConversacionResource($conversacion),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $conversacion = $this->chatService->verConversacion($this->usuarioId($request), $id);

        return response()->json([
            'data' => new ConversacionResource($conversacion),
        ]);
    }

    public function update(UpdateConversacionRequest $request, int $id): JsonResponse
    {
        $this->chatService->actualizarConversacion($this->usuarioId($request), $id, $request->validated());

        return response()->json([
            'message' => 'Conversación actualizada correctamente.',
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->chatService->eliminarConversacion($this->usuarioId($request), $id);

        return response()->json([
            'message' => 'Conversación eliminada correctamente.',
        ]);
    }

    public function mensajes(IndexConversacionRequest $request, int $id): JsonResponse
    {
        $result = $this->chatService->paginarMensajes(
            usuarioId: $this->usuarioId($request),
            conversacionId: $id,
            page: (int) $request->validated('page', 1),
            perPage: (int) $request->validated('per_page', 50),
        );

        return response()->json([
            'data'  => MensajeResource::collection($result['data']),
            'total' => $result['total'],
        ]);
    }

    /**
     * Envía un mensaje y devuelve la respuesta del modelo como Server-Sent Events.
     *
     * Eventos: inicio, fragmento, fin, error (ver §10.2 del plan de arquitectura).
     *
     * La cancelación es cerrar la conexión desde el navegador (AbortController):
     * el Service persiste lo generado hasta ese punto en su bloque finally.
     */
    public function enviarMensaje(StoreMensajeRequest $request, int $id): StreamedResponse
    {
        // Una respuesta en streaming es una petición larga: con un driver de
        // sesión con bloqueo, no liberarla impediría al usuario hacer cualquier
        // otra petición mientras dure. La API es stateless (JWT), así que lo
        // normal es que no haya sesión; se libera solo si el stack la montó.
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $archivosEntrada = $request->file('archivos');
        $archivos = is_array($archivosEntrada)
            ? array_values($archivosEntrada)
            : ($archivosEntrada !== null ? [$archivosEntrada] : []);

        // responder() valida antes de devolver el generador: así un 403, 404,
        // 422 o 429 sale con su status y no dentro de un stream con 200
        $generador = $this->chatService->responder(
            usuarioId: $this->usuarioId($request),
            conversacionId: $id,
            texto: (string) ($request->validated('contenido') ?? ''),
            buscarWeb: (bool) $request->validated('buscar_web', false),
            archivos: $archivos,
        );

        return response()->eventStream(function () use ($generador) {
            foreach ($generador as $evento) {
                yield new StreamedEvent(
                    event: $evento['evento'],
                    data: json_encode($evento['datos'], JSON_UNESCAPED_UNICODE) ?: '{}',
                );
            }
        }, headers: [
            // nginx bufferea las respuestas proxeadas: sin esto el usuario no
            // ve nada hasta que el modelo termina
            'X-Accel-Buffering' => 'no',
            'Cache-Control'     => 'no-cache, no-transform',
        ]);
    }

    private function usuarioId(Request $request): int
    {
        return (int) $request->user()->id;
    }
}
