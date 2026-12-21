# Backend — Laravel 13

## Stack

- Laravel 13 (PHP 8.3+)
- PostgreSQL 16, con la extensión `unaccent` (la crea la migración `0001_01_01_000003`; la usa `Search`)
- `tymon/jwt-auth` v2.3.0
- Eloquent (Active Record)
- Form Requests
- API Resources
- Traits reutilizables

## Arquitectura de capas

```
Http/Controllers/Api/<Modulo>/ → Orquesta la solicitud. Delega TODO a un Service.
Http/Requests/<Modulo>/        → Valida la entrada.
Http/Resources/<Modulo>/       → Serializa Eloquent → JSON. Define el contrato de respuesta.
Services/<Modulo>/             → Encapsula la lógica de negocio. Usa Traits. Llama a Models.
Models/                        → Active Record con Eloquent, plano (sin subcarpetas). Implementa JWTSubject si es usuario.
Traits/                        → Comportamiento reutilizable entre Services (Paginable, Search).
Enums/                         → Valores cerrados del dominio con su lógica. Se castean en el modelo.
Console/Commands/              → Comandos artisan (sufijo Command). Delgados: validan y delegan en un Service.
Integrations/<Proveedor>/      → Habla con un servicio externo detrás de un contrato (interface). Solo la usa un Service.
Jobs/                          → Procesamiento diferido (sufijo Job). Delgados: delegan en un Service.
Mail/                          → Mailables (sufijo Mail). La plantilla va en resources/views/mail/.
```

Toda comunicación con un proveedor externo pasa por `Integrations/`: contrato, cliente con la fachada `Http`, configuración, DTO y excepción propia. El *binding* del contrato va en `AppServiceProvider`. Criterio completo (síncrona o con Job, `packages/` vs `apps/`): `ai/context/architecture/integraciones.md`.

## Convenciones

| Elemento | Convención | Ejemplo |
|---|---|---|
| Nombre de tabla | Prefijo + español + singular | `mnt_usuario`, `ctl_estado` |
| Modelo Eloquent | PascalCase con prefijo | `MntUsuario`, `CtlEstado` |
| ID | Columna `id` autoincremental | `$table->id()` |
| Timestamps | `created_at`, `updated_at` | `$table->timestamps()` |
| Sufijos de clase | `Controller`, `Service`, `Request`, `Resource`, `Trait`, `Job`, `Mail`, `Command` | `UsuarioService` |
| Inyección de dependencias | Por constructor con `readonly` | `__construct(private readonly UsuarioService $service)` |
| Idioma | Español para dominio, inglés para código técnico | |

## Organización por módulo

Controllers, Requests, Resources y Services se agrupan en una subcarpeta por módulo, aunque tenga un solo archivo. Models, Enums, Traits, Jobs, Mail, Console e Integrations quedan planos.

| Capa | Carpeta | Namespace |
|---|---|---|
| Controller | `app/Http/Controllers/Api/Usuario/` | `App\Http\Controllers\Api\Usuario` |
| Request | `app/Http/Requests/Usuario/` | `App\Http\Requests\Usuario` |
| Resource | `app/Http/Resources/Usuario/` | `App\Http\Resources\Usuario` |
| Service | `app/Services/Usuario/` | `App\Services\Usuario` |

- La subcarpeta es el módulo en PascalCase y singular (`Usuario`, `Auth`, `SolicitudCompra`). La carpeta de rutas sigue en kebab-case y plural (`routes/api/usuarios/`).
- Las clases conservan su nombre completo (`UsuarioService`, no `Usuario\Service`): la carpeta agrupa y el nombre identifica.
- Una clase que usan varios módulos va en la carpeta del módulo dueño.
- **Models planos:** los comparten varios módulos (`MntUsuario`, catálogos `ctl_*`) y el prefijo `Ctl`/`Mnt` ya los ordena. Además, Laravel busca la factory a partir del namespace del modelo. Si la carpeta crece demasiado, se agrupan por subdominio (`Models/Catalogo/`) y cada modelo declara su factory en `newFactory()`.
- **Enums planos:** son valores del dominio que pueden usar varios módulos.

### Reglas entre módulos

Evitan que un cambio en un módulo rompa otro sin que nadie lo note: cada dependencia queda visible en un constructor y la lógica de cada dato vive en un solo lugar.

1. **Un módulo usa otro solo a través de sus Services**, inyectados por constructor. No usa Controllers, Requests ni Resources de otro módulo.
2. **Las tablas `mnt_*` las escribe y las interpreta solo su módulo dueño.** Si otro módulo necesita esos datos (p. ej. inventario necesita la cantidad comprometida en solicitudes de compra), los pide a un método del Service dueño, no consulta la tabla. Los catálogos `ctl_*` y `MntUsuario` se pueden leer directamente.
3. **Los Controllers solo usan clases de su módulo** y no consultan Models ni la fachada `DB`: piden los datos a su Service. Si necesitan algo de otro módulo, su Service lo pide al Service del otro módulo.
4. **Los Services no conocen HTTP:** no usan clases de `App\Http\` ni `Illuminate\Http\`, ni `response()` o `abort()`. Devuelven datos y lanzan excepciones (ver "Manejo de errores").
5. **No hay dependencias circulares entre módulos:** si A usa un Service de B, B no usa Services de A, ni directamente ni a través de otros módulos (A → B → C → A). Si ambos lo necesitan, lo común se extrae a un tercer módulo.
6. **Los Services no leen el usuario autenticado:** no usan la fachada `Auth` ni `auth()`. El Controller les pasa el usuario que ejecuta la acción (`$request->user()->id`) como parámetro. Un Service también corre desde Jobs y comandos, donde no hay sesión y `Auth::user()` es `null`. Excepción: el módulo Auth. Referencia: `UsuarioService::eliminar($id, $idActor)`.

`tests/Unit/ArquitecturaTest.php` verifica la organización por carpetas y las reglas 3, 4, 5 y 6 en cada ejecución de los tests. Las reglas 1 y 2 se revisan en el MR: las dos pasan por la regla 3 para los Controllers, pero un Service que consulta una tabla `mnt_*` de otro módulo solo se detecta en la revisión.

## Estados de una entidad (ADR-010)

Cuando una entidad tiene estados (borrador, enviada, aprobada…), se modelan con un Enum en `app/Enums/` casteado en el modelo.

- **Un método por acción**, no un método que sirva para varias: `permiteEdicion()`, `permiteEliminacion()`, `permiteEnvio()`. Que una entidad se pueda editar no significa que se pueda eliminar.
- Cada acción del Service valida su método antes de ejecutar y lanza `ReglaNegocioException` con un código propio (`SOLICITUD_NO_ELIMINABLE`).
- Las fechas de hitos (por ejemplo, la del primer envío) no se sobrescriben al repetir una transición; si hace falta registrar la repetición, se usa otra columna o la bitácora.
- Cada módulo documenta su tabla de estados y acciones, y la cubre con tests.

```php
enum EstadoSolicitud: string
{
    case BORRADOR = 'borrador';
    case OBSERVADA = 'observada';
    case ENVIADA = 'enviada';

    public function permiteEdicion(): bool
    {
        return in_array($this, [self::BORRADOR, self::OBSERVADA], true);
    }

    public function permiteEliminacion(): bool
    {
        return $this === self::BORRADOR;
    }
}
```

## Contrato de respuesta (debe coincidir con IApiResponses del frontend)

### Respuesta exitosa simple
```json
{ "message": "Operación exitosa." }
```

### Respuesta exitosa con datos
```json
{ "message": "Login exitoso.", "data": { ... } }
```

### Respuesta paginada (contrato crítico para fetchWithPagination del frontend)
```json
{ "data": [...], "total": 100 }
```

### Respuesta de objeto único
```json
{ "data": { ... } }
```

### Descargas de archivos

Los endpoints de la API devuelven `JsonResponse`, salvo los que entregan un archivo (Excel, PDF, CSV). Esos devuelven `Response` o `StreamedResponse` con `Content-Type` y `Content-Disposition`:

```php
public function descargar(int $id): StreamedResponse
{
    $archivo = $this->service->generarArchivo($id); // ['nombre' => ..., 'contenido' => ...]

    return response()->streamDownload(
        fn () => print($archivo['contenido']),
        $archivo['nombre'],
        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    );
}
```

- El Service genera el contenido; el Controller solo arma la respuesta.
- Si el archivo supera los umbrales de `ai/workflows/backend/create-job.md`, se genera en un Job y se descarga después.
- Los errores siguen el contrato estándar: se lanzan antes de empezar a enviar el archivo.

## Rutas

Organización por módulo: **cada módulo tiene su propia carpeta**, aunque contenga un solo archivo. `routes/api.php` es el maestro y carga automáticamente todas las carpetas.

```
routes/
├── api.php              → maestro: grupo auth:api que carga routes/api/*/*.php
└── api/
    ├── auth/
    │   └── auth.php     → login y refresh públicos; logout protegido
    └── usuarios/
        └── usuarios.php → rutas del módulo usuarios
```

- Crear un módulo = crear su carpeta `routes/api/{modulo}/`. No se edita `api.php`.
- **Protegido por defecto:** toda ruta exige JWT (`auth:api`). Una ruta pública se declara de forma explícita en su archivo: `->withoutMiddleware('auth:api')`. Además se agrega a `tests/rutas_publicas.php`; si no, la suite falla.
- Middleware adicional (permisos, throttle): `->middleware(...)` en la ruta o en un grupo dentro del archivo del módulo; se ejecuta después de `auth:api`.
- Otra autenticación (p. ej. API key): `Route::withoutMiddleware('auth:api')->middleware('...')->group(...)` dentro del archivo del módulo. Para el test de rutas cuenta como pública (no exige JWT): también va en `tests/rutas_publicas.php`, y su propia autenticación se prueba en los tests del módulo.
- Si un módulo crece, agrega más archivos a su carpeta (p. ej. `productos/productos.php`, `productos/categorias.php`).
- Los parámetros que son ids se restringen a números: `->whereNumber('usuario')`, también en `apiResource`. Un id con otro formato responde 404 sin llegar al FormRequest.

```
POST   /api/auth/login             → AuthController@login (pública)
POST   /api/auth/logout            → AuthController@logout (protegida)
POST   /api/auth/refresh           → AuthController@refresh (pública: renueva un token vencido dentro de refresh_ttl)

GET    /api/usuarios               → UsuarioController@index (protegida, paginada)
GET    /api/usuarios/{id}          → UsuarioController@show (protegida)
POST   /api/usuarios               → UsuarioController@store (protegida)
POST   /api/usuarios/{id}          → UsuarioController@update (protegida, simula PUT para multipart)
DELETE /api/usuarios/{id}          → UsuarioController@destroy (protegida)
```

## Validación (Form Requests)

- Un campo único que se valida al actualizar ignora el propio registro con `Rule::unique('mnt_usuario', 'email')->ignore($this->route('usuario'))`. No se arma el texto `"unique:tabla,campo,{$id}"` con datos de la URL o del request: una coma en el valor cambia la regla. Referencia: `UpdateUsuarioRequest`.
- **Los listados también se validan.** Los parámetros del query string (`page`, `per_page`, `search` y los filtros del módulo) pasan por un `IndexRequest` y el Controller los lee con `$request->validated(...)`, nunca con `request()`. `page` es entero ≥ 1, `per_page` es entero entre 1 y 100 (sin tope, `?per_page=100000` devuelve la tabla completa) y `search` es texto opcional. Sin validar, `?search[]=x` responde 500. Un filtro exacto que compara textos no distingue mayúsculas, igual que `search`. Referencia: `IndexUsuarioRequest`.

## Manejo de errores (ADR-019)

Barrera central en `app/Exceptions/ApiExceptionHandler.php`, registrada en `bootstrap/app.php`. Toda respuesta de error de la API usa el mismo contrato:

```json
{ "status": 422, "codigo": "VALIDACION", "message": "Texto para el usuario", "errors": { "campo": ["..."] } }
```

- `errors` solo en validación; `details` (clase, mensaje original, archivo, línea) solo con `APP_DEBUG=true`.
- Los mensajes de excepciones del framework o de la base de datos **nunca** se envían al cliente.
- Solo los 5xx se registran en el log (con `usuario_id`).
- **Los mensajes de error no llevan punto final** (FormRequest `messages()`, excepciones, `lang/es`). Ejemplo: `El nombre es obligatorio`.

| Caso | Status | `codigo` |
|---|---|---|
| Sin token / token inválido o vencido | 401 | `NO_AUTENTICADO` |
| Sin permiso | 403 | `SIN_PERMISO` |
| Recurso o ruta no encontrada | 404 | `NO_ENCONTRADO` |
| Método no permitido | 405 | `METODO_NO_PERMITIDO` |
| Validación (FormRequest) | 422 | `VALIDACION` |
| Regla de negocio | 422 | el definido al lanzarla |
| Demasiadas solicitudes | 429 | `DEMASIADAS_SOLICITUDES` |
| Cualquier otro | 500 | `ERROR_INTERNO` |

**Cómo reportar un error desde el código:** lanzar una excepción, nunca construir la respuesta.

```php
// Regla de negocio (422): el mensaje se muestra al usuario
throw new ReglaNegocioException('El producto no tiene stock suficiente', 'SIN_STOCK');

// Otro status con mensaje para el usuario
throw new ApiException('Credenciales incorrectas', 401, 'CREDENCIALES_INVALIDAS');
```

Prohibido en Controllers y Services: `try/catch` para devolver `response()->json([...], 4xx/5xx)`, `abort()` con mensajes, o capturar excepciones solo para formatearlas.

## Procesamiento diferido (ADR-015)

Las operaciones costosas se ejecutan fuera de la petición HTTP: la petición registra la intención (despacha un Job) y un worker la ejecuta después. Guía de cuándo usarlo: `ai/workflows/backend/create-job.md`.

**Jobs**

- Ubicación `app/Jobs/`; nombre en español, verbo + objeto + sufijo `Job` (`EnviarCorreoAprobacionJob`).
- Implementan `ShouldQueue` y usan `Queueable`.
- `handle()` es delgado y delega en un Service (ADR-010); el Job no contiene reglas de negocio.
- Se despachan desde el Service (`MiJob::dispatch($id)`), no desde el Controller.
- Reciben identificadores o modelos, nunca datos de la petición completos.
- Deben ser idempotentes: el worker reintenta hasta 3 veces (`--tries=3`) con límite de 90 s (`--timeout=90`).
- Los fallos definitivos quedan en `failed_jobs`: `php artisan queue:failed` y `php artisan queue:retry <id>`.
- No usan `ReglaNegocioException` para informar al usuario: no hay petición HTTP que responder.

**Tareas programadas**

- Se registran en `routes/console.php` con `Schedule::job(...)`, `Schedule::command(...)` o `Schedule::call(...)`.
- Usar `->withoutOverlapping()` en tareas que puedan tardar más que su frecuencia.
- `Schedule::call()` con `withoutOverlapping()` **exige** `->name('...')`; sin nombre, Laravel falla al arrancar (rompe incluso el build de la imagen).
- Preferir `Schedule::job(new MiJob)` para que la tarea programada también se ejecute en el worker.

**Infraestructura (desarrollo)**

- Perfil `queue` de `docker-compose.yml`: servicio `queue` (`queue:listen`, recarga el código en cada job) y servicio `scheduler` (`schedule:work`).
- Escalar workers: `docker compose --profile queue up -d --scale queue=3`. El scheduler es siempre una sola instancia.
- Cola por defecto en `database`; para más volumen, `QUEUE_CONNECTION=redis` con el perfil `redis` (reiniciar el worker al cambiarla).
- En producción se usa `queue:work` (no `queue:listen`) gestionado por la infraestructura del despliegue.

## Caché y Redis

- Por defecto caché, colas, sesiones y la lista negra de JWT usan la base de datos (`database`).
- Redis es **opcional**: servicio `redis` en `docker-compose.yml` con el perfil `redis` y cliente `predis` (`REDIS_HOST=redis`).
- Para usarlo: `docker compose --profile redis up -d` y `CACHE_STORE=redis` / `QUEUE_CONNECTION=redis` en `.env`.
- No escribir código que dependa de Redis directamente (`Redis::`); usar las fachadas `Cache` y `Queue`, que funcionan con cualquier driver.

## Documentación de la API (Scramble)

La especificación OpenAPI se genera automáticamente desde el código con `dedoc/scramble` (estándar de la Fase 04 para el ADR-023). No se escriben anotaciones `@OA`.

- UI: `/docs/api` y JSON: `/docs/api.json`. Solo accesibles con `APP_ENV=local` (403 en otros entornos).
- Exportar: `php artisan scramble:export` (genera `api.json`). Revisar advertencias: `php artisan scramble:analyze`.
- Seguridad: JWT Bearer en toda la API; las rutas con `withoutMiddleware('auth:api')` se documentan como públicas (`AppServiceProvider`).
- Errores: `app/OpenApi/ErroresExtension.php` documenta las excepciones con el contrato `{ status, codigo, message, errors? }`.

Scramble infiere de forma automática lo que ve en el controlador: FormRequest (422), middleware de auth (401), route model binding (404), `throw` directo en el controlador y los Resources (respuesta).

- Los Resources declaran `@mixin {Modelo}` en su PHPDoc para que Scramble conozca los tipos del modelo.
- **Decisión:** no se documentan los errores que se lanzan dentro de los Services (p. ej. `findOrFail` o `ReglaNegocioException`). No se agregan `@throws` para la documentación; esos errores siguen respondiendo con el contrato estándar aunque no aparezcan en `/docs/api`.

## Tests (ADR-021)

Los tests prueban el comportamiento del endpoint (lo que recibe el cliente), no los detalles internos. Corren en SQLite en memoria (`phpunit.xml`), sin tocar la base de desarrollo, y contra PostgreSQL cuando el cambio lo requiere (ver "Dónde corren").

**Cuándo se agregan tests.** Solo cuando cambia el comportamiento: un endpoint nuevo, o uno cuyo contrato (lo que recibe, lo que responde, sus códigos de error) o regla de negocio cambió. Un refactor que no cambia el comportamiento no agrega tests ni modifica los existentes: que la suite pase sin tocarla es la prueba de que el refactor es correcto. Si un refactor obliga a cambiar un test, ese test probaba un detalle interno; se corrige para que pruebe el comportamiento y el MR lo explica.

Cada endpoint nuevo o modificado tiene:

| Caso | Obligatorio |
|---|---|
| Camino feliz | Sí |
| 404 por pertenencia o propiedad, si el módulo filtra registros por usuario | Sí |
| 422 por cada regla de validación relevante del FormRequest | Sí, en un solo test con `#[DataProvider]`: una fila por regla. Las reglas que necesitan datos previos (`unique`, `exists`) pueden ir en su propio test |
| 422 por cada código de `ReglaNegocioException` que pueda lanzar el endpoint | Sí |
| 403 por rol o permiso | Cuando el endpoint tenga control por rol o permiso |

El 401 sin sesión no se escribe por endpoint: `tests/Feature/RutasProtegidasTest.php` recorre todas las rutas `api/*`, comprueba que las protegidas respondan 401 con el contrato estándar y que toda ruta pública esté declarada. Las públicas de los módulos de la plantilla están en el propio test; las del proyecto, en `tests/rutas_publicas.php`, que es del proyecto. Una ruta pública nueva se agrega a ese archivo con un comentario de por qué es pública, y el MR lo explica.

Además:

- Test unitario para parsers, cálculos y fórmulas del Service.
- Un test existente solo se modifica si la regla que prueba cambió; el MR lo explica.
- Los tests de 401 sin sesión por endpoint y los inventarios manuales de rutas protegidas que ya existan se pueden retirar: `RutasProtegidasTest` los cubre. El MR cita esta regla.
- Los tests de feature van en `tests/Feature/{Modulo}/` y los unitarios en `tests/Unit/`.
- No se fija un porcentaje mínimo de cobertura: los casos de la tabla son la exigencia.

**Dónde corren.** La plantilla no tiene pipeline de CI: la suite se corre en local antes de abrir el MR, y el agente de auditoría la vuelve a correr. No se ejecuta en `pre-push`, para que el push no dependa del tamaño de la suite.

- Siempre: `php artisan test` (SQLite en memoria).
- Además, contra PostgreSQL, cuando el cambio toca SQL crudo (`DB::raw`, `selectRaw`, `whereRaw`, `orderByRaw`, `DB::statement`), el trait `Search`, migraciones o funciones propias de PostgreSQL: `docker compose exec backend bash tests/pgsql.sh`. El script crea y usa la base `monorepo_test` (otra con `DB_TEST_DATABASE`, cuyo nombre debe terminar en `_test`) y se niega a correr contra la base de desarrollo. Recibe los mismos argumentos que `phpunit` (p. ej. `--filter=Usuario`). SQLite acepta SQL que PostgreSQL rechaza, así que la suite en SQLite no basta para esos cambios.

Referencia: `tests/Feature/Usuario/`, un archivo por endpoint, con los datos de prueba creados con `MntUsuario::factory()`.

## Guard de autenticación

- Guard `api` con driver `jwt`
- Proveedor `users` apuntando a `MntUsuario`
- Header requerido: `Authorization: Bearer {token}`

## Módulos implementados

### Auth
Carpeta `Auth/` en Controllers, Requests y Services.
- `AuthController` — login, logout, refresh
- `LoginRequest` — valida email y password
- `AuthService` — encapsula lógica JWT

### Usuarios
Carpeta `Usuario/` en Controllers, Requests, Resources y Services.
- `UsuarioController` — CRUD completo
- `IndexUsuarioRequest` — validación de los parámetros del listado (`page`, `per_page` con tope de 100, `search`)
- `StoreUsuarioRequest` — validación al crear
- `UpdateUsuarioRequest` — validación al actualizar (parcial con `sometimes`; email único con `Rule::unique()->ignore()`)
- `UsuarioResource` — serializa `MntUsuario` → `IUser { id, nombre, email }`
- `UsuarioService` — lógica de negocio, usa `Paginable` y `Search`; impide eliminar el propio usuario (422 `USUARIO_PROPIO_NO_ELIMINABLE`)
- `MntUsuario` — modelo Eloquent, implementa `JWTSubject`

## Traits compartidos

### Paginable
Provee `paginarQuery(Builder $query, int $page, int $perPage): array`
Retorna `{ data: Collection, total: int }` — compatible con `fetchWithPagination` del frontend.

### Search
Provee `aplicarSearch(Builder $query, string $term, array $campos): Builder`
No distingue mayúsculas ni tildes: `jose` encuentra "José" y `MARTÍNEZ` encuentra "Martinez".
- PostgreSQL: `unaccent(campo) ILIKE unaccent(término)`. Requiere la extensión `unaccent`, que crea la migración `0001_01_01_000003_create_unaccent_extension`. Es "trusted" desde PostgreSQL 13: la crea el dueño de la base sin ser superusuario, siempre que el usuario de la aplicación tenga el privilegio `CREATE` sobre la base. Antes de desplegar en un servidor nuevo, compruébalo con el usuario de la aplicación (`t` = puede crearla; `f` = un administrador debe crear la extensión o conceder el privilegio):
  ```bash
  psql -U <usuario> -d <base> -c "SELECT has_database_privilege(current_user, current_database(), 'CREATE')"
  ```
- Los comodines del término (`%`, `_`) se escapan con `!` y la consulta lleva `ESCAPE '!'`: `?search=_` busca un guion bajo literal, no cualquier carácter. No se usa `\` como escape: con PHP < 8.4, pdo_pgsql lee `'\'` en SQL crudo como una comilla escapada y deja sin enlazar los `?` siguientes (SQLite no lo detecta). Ningún SQL crudo con `?` lleva literales con `\`.
- SQLite (tests): `unaccent(campo) LIKE unaccent(término)`; `tests/TestCase.php` registra una función `unaccent` equivalente, así que los tests de feature prueban el comportamiento de la búsqueda. La sintaxis del SQL crudo no se valida en SQLite: un cambio en el trait se prueba también contra PostgreSQL con `tests/pgsql.sh` (ver "Tests").
- Toda búsqueda por texto usa este trait. No se escribe `ILIKE` ni `unaccent` a mano en las consultas.
- `unaccent(campo)` no usa índices normales. Si un módulo busca en una tabla grande y se nota lento, se agrega un índice con `pg_trgm` sobre una función envoltorio `IMMUTABLE`; no hace falta de entrada.
