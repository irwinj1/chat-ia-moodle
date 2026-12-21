# Backend — chat-innovacion

Lo propio de este proyecto en `apps/backend`. Amplía lo que define la plantilla en `ai/context/architecture/backend.md`; no lo reemplaza salvo donde se indique.

---

## Módulos

### Chat

Conversaciones entre un usuario y un agente, con respuestas del modelo en streaming.

- **Tablas:** `mnt_conversacion` (hilo), `mnt_mensaje` (mensajes).
- **Service:** `app/Services/Chat/ChatService.php`.
- **Controller:** `app/Http/Controllers/Api/Chat/ChatController.php`.
- **Rutas:** `routes/api/chat/chat.php`.

Endpoints:

| Método y ruta | Qué hace |
|---|---|
| `GET /api/conversaciones` | Conversaciones del usuario, paginadas |
| `POST /api/conversaciones` | Crea una con `agente_id` y `modelo_id` |
| `GET /api/conversaciones/{id}` | Detalle |
| `PATCH /api/conversaciones/{id}` | Renombra, cambia de modelo o archiva |
| `DELETE /api/conversaciones/{id}` | Borra la conversación y sus mensajes |
| `GET /api/conversaciones/{id}/mensajes` | Historial paginado |
| `POST /api/conversaciones/{id}/mensajes` | **Devuelve `text/event-stream`**, no JSON |

Decisiones que no se deducen del código:

- **El endpoint de mensajes no devuelve JSON.** Responde SSE con los eventos `inicio`, `estado` (cuando consulta internet), `fuentes` (fuentes web encontradas), `fragmento`, `fin` y `error`. Acepta opcionalmente `buscar_web: true` para enriquecer la respuesta con resultados actualizados y fecha actual; las fuentes consultadas se persisten en `mnt_mensaje.fuentes_web`. Es la única ruta de la API que no sigue el contrato normal de respuesta.
- **`ChatService::responder()` valida antes de devolver el generador.** El cuerpo de una función generadora en PHP no se ejecuta hasta la primera iteración; si las validaciones vivieran dentro, un 403, 404, 422 o 429 llegaría al cliente como un 200 con el error dentro del stream. Por eso la validación está en `responder()` y la emisión en el método privado `transmitir()`.
- **Los Controllers reciben el id del usuario, no el modelo.** `tests/Unit/ArquitecturaTest.php` rechaza que un Controller use `App\Models`; el Service resuelve el usuario.
- **Un mensaje se guarda siempre, aunque falle.** El bloque `finally` de `transmitir()` persiste lo generado con `estado` = `completo`, `cancelado` (el usuario cerró la conexión) o `error` (falló el proveedor). El texto parcial no se pierde.
- **La cancelación es cerrar la conexión HTTP.** No hay endpoint de "detener" ni bandera en caché: con SSE basta que el navegador aborte la petición.
- **Ventana de contexto.** Se envían el prompt del agente, los últimos `chat.mensajes_contexto` mensajes completos y el actual. Si la estimación supera el 70 % de `ctl_modelo_ia.ventana_contexto`, se recortan los más antiguos. La estimación es burda a propósito (4 caracteres ≈ 1 token): contar tokens de verdad exigiría el tokenizador de cada proveedor.

### Modelos de IA

- **Tablas:** `ctl_modelo_ia` (catálogo), `mnt_usuario_modelo` (asignación por usuario).
- **Service:** `app/Services/ModeloIa/ModeloIaService.php`.
- **Middleware:** `app/Http/Middleware/EsAdministrador.php` protege las rutas de administración (`403 REQUIERE_ADMIN`).

| Método y ruta | Quién | Qué hace |
|---|---|---|
| `GET /api/modelos` | cualquiera | Modelos que **ese** usuario puede usar; alimenta el selector del chat |
| `GET /api/modelos/catalogo` | ADMIN | Catálogo completo, **incluidos los inactivos** |
| `POST /api/modelos/sincronizar` | ADMIN | Trae el catálogo del proxy; con `activar: true` los deja listos |
| `PATCH /api/modelos/{id}` | ADMIN | Habilita, deshabilita o renombra un modelo |
| `GET /api/roles/{rol}/modelos` | ADMIN | Modelos que recibe todo usuario de ese rol |
| `PUT /api/roles/{rol}/modelos` | ADMIN | Reemplaza el conjunto del rol |
| `GET /api/usuarios/{id}/modelos` | ADMIN | Modelos asignados a un usuario |
| `PUT /api/usuarios/{id}/modelos` | ADMIN | Reemplaza el conjunto asignado |
| `PUT /api/usuarios/{id}/litellm-virtual-key` | ADMIN | Asigna/revoca la Virtual Key; responde solo si quedó configurada |

### Cómo se decide a qué modelo tiene acceso alguien

Un `ADMIN` usa todos los activos. Para el resto el acceso es la **unión** de dos fuentes:

| Fuente | Tabla | Para qué |
|---|---|---|
| El rol | `mnt_rol_modelo` | La base que le toca a todos los de ese rol |
| La persona | `mnt_usuario_modelo` | Excepciones que se suman a lo anterior |

**Unión, no intersección.** El rol marca el mínimo común y la asignación individual añade: quitar un modelo del rol no se lo arrebata a quien lo tenga asignado aparte. Está cubierto por un test, porque es la clase de regla que se rompe sin que nadie lo note.

Esto resuelve el registro público: una cuenta nueva ya puede chatear con lo que da su rol, sin que un administrador la habilite una por una.

La función que resuelve la unión es `ModeloIaService::idsPermitidosPara()`, y la usan **tanto `permitidosPara()` como `autorizar()`**. Si solo la usara la primera, el selector ofrecería modelos que el envío rechaza con 403.

Un modelo deshabilitado no se ofrece aunque lo dé el rol: `activo` manda sobre todo lo demás. La autorización se resuelve **antes** de cada petición al proveedor.

**Poner en marcha un entorno nuevo.** Un modelo solo aparece en el selector si está `activo` **y** el usuario tiene acceso. Recién migrada la base, la tabla está vacía y el selector se ve vacío; el orden es:

```bash
php artisan modelos:sincronizar --activar    # trae el catálogo y lo deja usable
# luego, para un usuario que no sea ADMIN:
#   PUT /api/usuarios/{id}/modelos  { "modelo_ids": [1, 2] }
```

Sin `--activar` los modelos entran inactivos, que es lo correcto en producción (un administrador decide qué se expone) pero deja el selector vacío hasta que alguien los habilite. El comando lo avisa.

La sincronización **no pisa** el nombre ni el estado que haya puesto un administrador, y los modelos que desaparecen del proxy se **desactivan, no se borran**: las conversaciones que los referencian siguen siendo válidas.

### Agentes (opcionales)

- **Tabla:** `ctl_agente`. **Service:** `app/Services/Agente/AgenteService.php`. **Endpoint:** `GET /api/agentes`.

**Esta es una plataforma de chat general: el agente no es obligatorio.** `mnt_conversacion.agente_id` es nullable y sin agente se usa el prompt neutro de `config/chat.php`, que solo fija el idioma y la honestidad sin imponerle al modelo una personalidad. Un agente es para cuando alguien quiere un asistente especializado, no el modo por defecto.

Con `CHAT_PROMPT_SISTEMA=""` la conversación va **sin mensaje de sistema** y el modelo responde tal cual viene de fábrica.

El comportamiento anterior (agente obligatorio) hacía que el modelo se presentara con una personalidad que el usuario no había pedido.

`prompt_sistema` no se expone en el Resource: es configuración interna. `herramientas` se almacena como metadato versionado, pero todavía no se ejecuta.

### Versionado de agentes

`ctl_agente_version` guarda snapshots inmutables de nombre, descripción, prompt, modelo, parámetros, herramientas y archivos. La migración crea la versión 1 publicada a partir de cada agente existente. `AgenteVersionService::publicarSiguiente()` crea nuevas versiones sin modificar las anteriores; el historial y la publicación se protegen con `EsAdministrador` en `GET/POST /api/agentes/{id}/versiones`.

Cada generación resuelve la versión publicada al iniciar, usa su prompt/parámetros y persiste el ID en `mnt_mensaje.version_agente_id`; el historial devuelve ese ID para auditoría. Los campos de herramientas/archivos son todavía inventario declarativo: no habilitan ejecución ni acceso a archivos.

### Inventario OpenClaw

`php artisan agents:analyze-openclaw --config=/ruta/openclaw.json --guidance=/ruta/agent-guidance --projects=/ruta/projects` genera un informe JSON de solo lectura. No importa ni ejecuta código. El informe omite valores de prompts, rutas de workspace y credenciales; marca comandos para reconstrucción en sandbox.

`php artisan agents:import-openclaw --config=/ruta/openclaw.json` también es un dry-run por defecto. Solo `--apply` escribe: conserva `external_id`, crea snapshots versionados, no duplica una importación idéntica y deja los agentes nuevos inactivos hasta que un administrador los active. Solo importa metadatos del agente; no copia archivos de workspace ni ejecuta herramientas/comandos. La importación de archivos y automatizaciones requiere una fase posterior y una copia saneada.

Administración: `GET/POST /api/agentes/{id}/versiones` permite consultar/publicar snapshots y `PATCH /api/agentes/{id}/estado` permite al administrador activar/desactivar un agente. Son rutas protegidas por `EsAdministrador`.

---

## Integración: Moodle

`app/Integrations/Moodle/`, detrás de `MoodleContrato`. La URL de cada instancia se configura en `MOODLE_INSTANCES` como un mapa JSON de clave interna a URL base HTTPS; el cliente no acepta URLs enviadas por el navegador ni sigue redirecciones. El token se envía en el cuerpo POST del Web Service REST, nunca en la URL, y la excepción no registra el cuerpo de la petición.

- `POST /api/moodle/connections` valida el token con `core_webservice_get_site_info` y lo guarda cifrado con el cast `encrypted` de Laravel.
- `GET /api/moodle/connections` devuelve solo las conexiones del usuario autenticado y nunca el token.
- `DELETE /api/moodle/connections/{instanceKey}` revoca solo la conexión del usuario autenticado y elimina el token activo.
- `GET /api/moodle/courses?instance_key=...` consulta `core_enrol_get_users_courses` usando el `moodle_user_id` validado al conectar; ignora cualquier ID de usuario enviado por el navegador.
- `GET /api/moodle/categories?instance_key=...` devuelve las categorías visibles con el token individual.
- `GET /api/moodle/assignments?instance_key=...&course_id=...` consulta `mod_assign_get_assignments` para el curso autorizado por la identidad Moodle.
- `GET /api/moodle/assignments/{assignmentId}/submissions?instance_key=...&course_id=...` comprueba que la asignación pertenece al curso y consulta `mod_assign_get_submissions`.[4]
- Las entregas devuelven texto `onlinetext` normalizado (máximo 50 000 caracteres, con indicador de truncamiento) y solo una bandera de adjuntos; no exponen nombres ni descargan archivos. Las entregas solo con archivos no son evaluables todavía.
- `POST /api/moodle/course-operations` guarda un plan de creación idempotente sin llamar a Moodle.
- `POST /api/moodle/course-operations/{id}/approve` exige confirmación del dueño de la operación. Revisa el `shortname` antes de crear para evitar duplicados y guarda el resultado sin token.

La creación usa `core_course_get_courses_by_field` y `core_course_create_courses`. El token de la conexión determina las capacidades Moodle; el backend no permite suministrar funciones webservice arbitrarias. Una operación ejecutándose bloquea confirmaciones concurrentes; un fallo recuperable puede reintentarse y vuelve a consultar el `shortname` antes de crear.

Variables: `MOODLE_INSTANCES`, `MOODLE_CONNECT_TIMEOUT` y `MOODLE_TIMEOUT`. El valor de ejemplo en `.env.example` es ficticio. La lista de instancias es configuración institucional confiable, no una URL aportada por el usuario, para evitar SSRF.

La versión 5.x de Moodle documenta las funciones externas de assignments/submissions; su disponibilidad debe validarse con el token del sitio antes de producción.[3][4] La lectura de entregas está implementada para texto online solamente. No se descargan ni analizan archivos, y todavía no hay generación de evaluación con IA ni publicación de calificaciones.

---

## Integración: proxy institucional de IA

`app/Integrations/ProxyIa/`, detrás del contrato `ProxyIaContrato`. Los Services dependen de la interfaz, nunca del cliente HTTP.

- `ProxyIaCliente` es el **único** lugar que conoce la URL y la API key del proveedor.
- Gateway **LiteLLM Proxy**, compatible con la API de OpenAI (`/v1/models`, `/v1/chat/completions`). Ollama se configura como proveedor en LiteLLM (`ollama_chat/<modelo>`); el backend nunca llama directamente al puerto de Ollama.
- IDs de modelo conservan el formato `ollama/<modelo>` que LiteLLM expone en `model_name`; `modelos:sincronizar` solo sincroniza lo permitido por la Virtual Key.
- `AI_PROXY_API_KEY` es la Virtual Key de catálogo/compatibilidad enviada en `Authorization: Bearer <key>` (nunca `LITELLM_MASTER_KEY`); las Virtual Keys personales se guardan cifradas en `mnt_usuario.litellm_virtual_key` y se usan en cada generación. Nunca se exponen en recursos ni al frontend.
- `AI_PROXY_REQUIRE_USER_VIRTUAL_KEY=true` impide usar la clave compartida de transición cuando una cuenta no tiene su propia clave. Mantenerlo `false` solo durante la asignación gradual; activarlo tras aprovisionar a todos los docentes activos.
- Para despliegue local, el gateway **Ollama + LiteLLM Proxy** está extraído en el stack independiente `../ollama-litellm/` y se conecta a `chat-innovacion` mediante `docker-compose.gateway.yml` sobre la red compartida `ia_gateway_net`; Ollama y la BD de LiteLLM no publican puertos al host y LiteLLM Admin UI (`/ui`) queda en loopback (`127.0.0.1:4000`). Ver `../MANUAL_DESPLIEGUE_STACK.md`.
- El lector de SSE acumula en un búfer porque un chunk de red puede cortar un evento a la mitad; un evento ilegible se registra en el log sin tumbar la generación.
- **Dos timeouts separados** (`AI_PROXY_CONNECT_TIMEOUT`, `AI_PROXY_STREAM_TIMEOUT`): en streaming lo que debe acotarse es el primer byte, no la duración total de una respuesta legítima.
- Los errores del proveedor se traducen al contrato de error de la API: `429` → `PROXY_SATURADO` (503), `5xx` → `PROXY_NO_DISPONIBLE` (502), timeout → `PROXY_TIMEOUT` (504).
- **`x-litellm-call-id` (con respaldo en `x-request-id`) se guarda en `mnt_mensaje.id_peticion_proxy`** (y en `mnt_moodle_evaluacion.litellm_request_id`): es el identificador con el que se audita o se reclama una generación ante quien opera el proxy.

---

## Amplía "Módulos implementados → Auth"

`AuthService::login()` ya no devuelve `allowed_routes` hardcodeado: las calcula según `mnt_usuario.rol`. Todos ven `chat` y `home`; solo un `ADMIN` ve `usuarios`. El login también rechaza las cuentas con `activo = false` (`USUARIO_INACTIVO`, 403).

La respuesta incluye un campo nuevo, `rol`.

---

## Amplía "Módulos implementados → Usuarios"

`mnt_usuario` gana dos columnas: `rol` (`ADMIN` | `USUARIO`, por defecto `USUARIO`) y `activo` (por defecto `true`).

`UsuarioResource` expone ambas. `rol` lo necesita la pantalla de configuración para avisar de que las asignaciones de un administrador no cambian nada: ya usa todos los modelos habilitados.

---

## Roles y permisos

No hay tablas de rol ni de permiso: para el alcance de esta plataforma, un enum en `mnt_usuario` más la asignación explícita de modelos es suficiente.

| Rol | Puede | Ve en el menú |
|---|---|---|
| `USUARIO` | Chatear con los modelos que tenga asignados en `mnt_usuario_modelo` | Solo `Chat` |
| `ADMIN` | Todo lo anterior con cualquier modelo activo, más administrar usuarios, roles y asignaciones | `Chat`, `Inicio`, `Usuarios`, `Configuración` |

**Un USUARIO solo ve el chat.** Es lo único que la plataforma le ofrece; `Inicio` y el resto son pantallas de administración.

### Dos entradas, una por tipo de cuenta

| Ruta frontend | Endpoint | Quién | Cómo |
|---|---|---|---|
| `/login` | `POST /api/auth/codigo/solicitar` + `/verificar` | cualquiera | Correo y código de un solo uso |
| `/acceso-admin` | `POST /api/auth/login` | **solo ADMIN** | Correo y contraseña |

`AuthService::login()` **rechaza con 403 `REQUIERE_ADMIN` a quien no sea administrador**, aunque la contraseña sea correcta. No es decorativo: las cuentas de usuario tienen una contraseña aleatoria que nadie conoce, así que sin esa comprobación la puerta quedaría abierta a cualquiera que adivinara una.

**Un ADMIN puede usar las dos vías.** Se le deja el código a propósito: si olvida la contraseña, su buzón institucional es lo único que le queda, y exigir acceso a ese buzón no es más débil que una clave.

### Acceso por código de un solo uso

`config/acceso.php`, tabla `mnt_codigo_acceso`. Decisiones que no se deducen del código:

- **Se guarda el hash del código, no el código.** Quien lea la base no debe poder entrar como otro; es el mismo criterio que con las contraseñas.
- **`solicitar()` responde igual exista o no la cuenta.** Si dijera "ese correo no está registrado", cualquiera podría averiguar quién tiene cuenta probando direcciones. El que no existe simplemente no recibe nada, y queda anotado en el log.
- **El mismo error para "no existe", "venció" y "no coincide"** (`CODIGO_INVALIDO`): distinguirlos le diría a quien prueba si acertó el correo.
- **Límite de intentos por código** (`CODIGO_MAX_INTENTOS`): sin él, 6 caracteres se prueban por fuerza bruta. Al quinto fallo el código se anula y hay que pedir otro.
- **Pedir un código nuevo invalida el anterior**, o quedarían varios vivos a la vez.
- **El alfabeto excluye los caracteres que se confunden al leerlos** (O/0, I/1/L, S/5, B/8, Z/2). Quien teclea mal un código cree que el sistema falla, y lo paga el soporte.
- **Throttle en las dos rutas.** `solicitar` envía un correo de verdad: sin límite es un amplificador de spam contra un buzón ajeno.
- **El correo no se encola.** El usuario está esperando con la pantalla abierta; un trabajador caído convertiría el login en un silencio sin explicación.

**`SESSION_TTL_MINUTES` es un único valor** que `config/jwt.php` aplica a `ttl` y a `refresh_ttl` a la vez. Si el refresh fuera mayor, el interceptor de Axios renovaría el token vencido sin avisar y la sesión duraría de más sin que nadie lo notara.

`php artisan codigos:purgar` borra los de más de un día.

### Registro público

`POST /api/auth/registro` (sin sesión, declarada en `tests/rutas_publicas.php`). Crea la cuenta y le envía su primer código.

**No pide contraseña**: se entra con código, así que exigirla sería pedir un dato que nunca se usa. Se guarda una aleatoria porque la columna es `NOT NULL` y el guard la espera; nadie la conoce, y por eso el login con contraseña está cerrado a los no-administradores.

**No abre sesión.** Hay que canjear el código primero: si registrarse autenticara de inmediato, cualquiera entraría poniendo la dirección de otra persona.

**El rol no se toma de la petición: lo fija `AuthService::registrar()` en `USUARIO`.** Si `rol` llega en el cuerpo se ignora, porque el Service no lo lee de ahí.

Una cuenta recién registrada recibe los modelos que dé su rol (`mnt_rol_modelo`); si ese rol no tiene ninguno, verá el selector vacío hasta que un administrador se los habilite.

### Qué protege a la plataforma de quedarse sin administrador

- `routes/api/usuarios/usuarios.php` entero va detrás de `EsAdministrador`. Antes no: cualquier cuenta autenticada podía crear un usuario con `rol: ADMIN` y escalar privilegios.
- `UsuarioService::protegerAlActor()` impide que un administrador **se quite a sí mismo el rol** (`ROL_PROPIO_NO_MODIFICABLE`) o **se desactive** (`USUARIO_PROPIO_NO_DESACTIVABLE`). Si fuera el último ADMIN activo, nadie podría volver a administrar nada desde la interfaz. Sí puede editar su nombre y su correo.

---

## Configuración propia

`config/chat.php`, con sus variables en `.env`:

| Clave | Variable | Para qué |
|---|---|---|
| `mensajes_contexto` | `CHAT_MENSAJES_CONTEXTO` | Mensajes previos que se envían al modelo |
| `tokens_diarios_por_usuario` | `CHAT_TOKENS_DIARIOS_POR_USUARIO` | Tope diario; `0` = sin tope |
| `retencion_meses` | `CHAT_RETENCION_MESES` | Meses que se conservan las conversaciones archivadas |
| `max_caracteres_mensaje` | `CHAT_MAX_CARACTERES_MENSAJE` | Longitud máxima de un mensaje |
| `prompt_sistema` | `CHAT_PROMPT_SISTEMA` | Prompt de las conversaciones **sin agente**; vacío = sin mensaje de sistema |
| `temperatura_por_defecto` | `CHAT_TEMPERATURA` | Temperatura cuando no hay agente que la defina |

`config/services.php` agrega `proxy_ia` (`AI_PROXY_BASE_URL`, `AI_PROXY_API_KEY`, y los dos timeouts).

---

## Correcciones a código base de la plantilla

Estas se mantienen en el proyecto y **se proponen aguas arriba**; no son excepciones a una regla escrita, así que no van en `excepciones.md`.

- **`.gitattributes` en la raíz.** El repositorio se creó en Windows sin él y 120 de 219 archivos quedaron versionados con CRLF: los git hooks no se ejecutaban en ningún shell POSIX y los parches de `actualizar-plantilla.md` no aplicaban. La plantilla debería traerlo.
- **`apps/backend/docker/entrypoint.sh` sin permiso de ejecución.** Faltaba el `git update-index --chmod=+x` del paso 6 de `crear-proyecto.md`.
- **PHP 8.4.28 en `docker/backend/Dockerfile`.** El branch 8.3 recibe parches de seguridad solo hasta el 2026-12-31.

---

## Motor propio de agentes, aprobaciones, sandbox y workspace privado

- **Motor (`app/Services/MotorAgente/`):** `CatalogoHerramientasService`, `RegistroHerramientasService` y `EjecutorAgenteService`.
  - Clasifica herramientas en Tipo A (`lectura`, incluyendo `web_search` respaldada por `BusquedaWebContrato`), Tipo B (`escritura`, pausa obligatoria en `mnt_aprobacion_ejecucion`), Tipo C (`sandbox`, microservicio Python aislado en `docker/sandbox/` detrás de `SandboxContrato`) y Tipo D (`prohibida`, siempre bloqueada).
  - Controla iteraciones máximas, llamadas máximas, cancelación cooperativa vía `Cache`, concurrencia Ollama vía `Cache::lock`, y registra cada paso en `mnt_ejecucion_herramienta` y `mnt_evento_auditoria` (sin secretos).
  - Endpoints: `GET /api/herramientas`, `GET/POST /api/ejecuciones-agente`, `GET /api/ejecuciones-agente/{id}`, `POST /api/ejecuciones-agente/{id}/cancelar`, `GET /api/aprobaciones`, `POST /api/aprobaciones/{id}/aprobar|rechazar`.
- **Workspace privado y memoria (`app/Services/Workspace/`):** `mnt_archivo_workspace` y `mnt_memoria_agente` estrictamente aislados por `usuario_id`. Endpoints: `/api/workspace/archivos` y `/api/workspace/memorias`.
- **Auditoría y consumo (`app/Services/Auditoria/`):** `mnt_evento_auditoria` con redacción automática de llaves sensibles (`token`, `secret`, `api_key`, `wstoken`, `password`). Endpoints: `GET /api/auditoria` y `GET /api/consumo/mio`.
- **Moodle (Fases 5–7 completas):** agrega `GET /api/moodle/courses/{id}/contents`, `GET /api/moodle/course-operations`, `POST /api/moodle/course-operations/{id}/reject`, `GET/PATCH /api/moodle/grade-evaluations/{id}`, `PATCH /api/moodle/grade-evaluations/{id}/review` (edición docente que invalida aprobación previa) y `POST /api/moodle/grade-evaluations/{id}/reject`.
- **Infraestructura concurrente (Fase 0):** `docker/backend/Dockerfile` usa `php:8.4.28-fpm` + `nginx` (`fastcgi_buffering off`), `docker-compose.yml` usa `queue:work --tries=1 --timeout=300` + servicio `sandbox` aislado sin Docker socket, y `docker-compose.prod.yml` endurece producción.

## Sources

[3] https://docs.moodle.org/dev/Web_service_API_functions — Moodle Web service API functions
[4] https://raw.githubusercontent.com/moodle/moodle/MOODLE_503_STABLE/public/mod/assign/externallib.php — Moodle 5.3 assignment external API source

