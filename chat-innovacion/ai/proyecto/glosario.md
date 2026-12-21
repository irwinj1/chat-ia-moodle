# Glosario — chat-innovacion

Términos del dominio de este proyecto. Complementa `ai/context/glossary.md`.

| Término | Significado |
|---|---|
| **Agente** | Configuración de comportamiento: un prompt de sistema, una temperatura y, opcionalmente, un modelo preferido. Tabla `ctl_agente`. Lo elige el usuario al empezar a conversar. |
| **Modelo** | Un modelo de lenguaje disponible en el proxy institucional. Tabla `ctl_modelo_ia`. Lo que identifica al modelo ante el proveedor es `clave_modelo`, no el `id` ni el `nombre`. |
| **`clave_modelo`** | Identificador exacto que devuelve `GET /v1/models` del proxy y que se envía en `/v1/chat/completions` (p. ej. `openai/gpt-4o`). El `nombre` es la etiqueta que ve el usuario y puede cambiarla un administrador. |
| **Conversación** | Hilo entre un usuario y un agente. Tabla `mnt_conversacion`. Guarda el modelo con el que empezó, pero el usuario puede cambiarlo a mitad del hilo. |
| **Mensaje** | Una intervención dentro de una conversación: del usuario, del asistente o del sistema. Tabla `mnt_mensaje`. No se edita: solo tiene `created_at`. |
| **Fragmento** | Cada trozo de texto que llega del modelo mientras genera. Se emite al navegador como un evento SSE `fragmento` y se acumula en el cliente. |
| **Estado del mensaje** | `completo` (terminó bien), `cancelado` (el usuario cerró la conexión) o `error` (falló el proveedor). En los dos últimos el texto parcial se conserva. |
| **Ventana de contexto** | Cuántos mensajes previos se envían al modelo en cada petición. No es lo mismo que el historial, que se guarda entero. La controla `chat.mensajes_contexto`. |
| **`ventana_contexto`** | Capacidad en tokens del modelo, según el proveedor. Se usa para recortar el contexto cuando la estimación pasa del 70 %. |
| **Proxy de IA** | Gateway institucional compatible con la API de OpenAI (`proxyia.egob.sv`), por el que pasan todas las peticiones a modelos. La API key solo vive en el backend. |
| **`id_peticion_proxy`** | El `x-litellm-call-id` (o `x-request-id` como respaldo) de la respuesta del proxy, guardado en cada mensaje del asistente. Es el identificador con el que se audita o se reclama una generación ante quien opera el proxy. |
| **Cuota diaria** | Tope de tokens de respuesta por usuario y día (`chat.tokens_diarios_por_usuario`). Al superarlo la API responde `429 CUOTA_AGOTADA` sin llamar al proveedor. |
