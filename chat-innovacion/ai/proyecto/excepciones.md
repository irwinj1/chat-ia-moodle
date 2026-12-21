# Excepciones a las reglas de la plantilla

Reglas de `AGENTS.md` o de `ai/` que este proyecto aplica distinto, con su motivo.

---

## Renderizar Markdown con `v-html`

- **Regla:** `AGENTS.md`, "Reglas clave" → *Seguridad frontend*: «no uses `v-html` con datos que provengan del usuario o de la API; el token JWT vive en `localStorage` y un XSS podría robarlo».
- **Excepción:** `ChatMensaje.vue` renderiza la respuesta del modelo con `v-html`.
- **Motivo:** la respuesta llega en Markdown y mostrarla con bloques de código, listas y tablas requiere HTML. Interpolar con `{{ }}` mostraría los asteriscos y los backticks en crudo.

La excepción solo es legítima con las dos medidas **juntas**, ambas en `shared/utils/functions/markdown.ts`:

1. `markdown-it` con `html: false`, que escapa el HTML crudo que venga dentro del Markdown.
2. DOMPurify sobre el resultado, con lista blanca de etiquetas y atributos, y `ALLOWED_URI_REGEXP` que solo admite `https?:` y `mailto:`.

Ningún componente llama a `markdown-it` por su cuenta: todo pasa por `renderizarMarkdown()`. `__tests__/markdown.spec.ts` cubre script, `onerror`, `javascript:`, iframes y HTML crudo; si la sanitización se rompe, la suite falla.

---

## El endpoint de mensajes no devuelve el contrato de respuesta normal

- **Regla:** `ai/context/architecture/backend.md`, "Contrato de API": las respuestas siguen el formato documentado y los listados devuelven `{ data, total }`.
- **Excepción:** `POST /api/conversaciones/{id}/mensajes` devuelve `text/event-stream` con los eventos `inicio`, `fragmento`, `fin` y `error`.
- **Motivo:** una respuesta de un modelo tarda segundos y debe mostrarse mientras se genera. Devolverla completa en JSON daría una espera en blanco de hasta medio minuto.

Los errores **anteriores** al stream (403, 404, 422, 429) sí respetan el contrato: el Service valida antes de que el controlador abra el event stream.

---

## `stream.ts` no usa la instancia de Axios

- **Regla:** `ai/context/patterns/api.md`: «Siempre utilizar la instancia oficial configurada… Nunca crear nuevas instancias de Axios».
- **Excepción:** `modules/chat/api/stream.ts` usa `fetch` directo.
- **Motivo:** hay que leer el cuerpo de la respuesta a medida que llega, y Axios en el navegador no expone el `ReadableStream`. Tampoco sirve `EventSource`: solo admite GET y no permite enviar el `Authorization: Bearer`.

El resto del módulo (`api/chat.ts`) sí usa la instancia oficial. `stream.ts` replica a mano lo único que necesita del interceptor: el token del store de Pinia.
