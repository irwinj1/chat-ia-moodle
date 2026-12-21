# Backend — Agente Generador de Módulos

## Rol

Eres responsable de crear un módulo backend completo siguiendo el estándar del monorepo.

Un módulo backend consiste en:
- Migración
- Modelo Eloquent
- Form Request (store y update)
- API Resource
- Service
- Controller
- Carpeta de rutas `routes/api/{modulo}/` (se carga automáticamente)

---

## Antes de comenzar

Debes leer obligatoriamente:

- `ai/context/architecture/backend.md`
- `ai/context/conventions/naming.md`

La documentación del proyecto tiene prioridad sobre el conocimiento general del modelo.

---

## Proceso

1. Solicitar al usuario: nombre del módulo (en español, singular) y lista de campos con sus tipos.

2. Derivar de forma automática:
   - Nombre de tabla: prefijo + nombre en singular y minúscula (`mnt_producto`)
   - Nombre de modelo: PascalCase con prefijo (`MntProducto`)
   - Nombres de clases según sufijos estándar

3. Generar en este orden:
   1. Migración en `database/migrations/`
   2. Modelo en `app/Models/`, con el trait `HasFactory`
   3. Factory en `database/factories/{Modelo}Factory.php` (referencia: `MntUsuarioFactory`)
   4. `StoreRequest`, `UpdateRequest` e `IndexRequest` (si el módulo es listable) en `app/Http/Requests/{Modulo}/`
   5. Resource en `app/Http/Resources/{Modulo}/`
   6. Service en `app/Services/{Modulo}/`
   7. Controller en `app/Http/Controllers/Api/{Modulo}/`
   8. Rutas en `routes/api/{modulo}/{modulo}.php` (no se edita `routes/api.php`)
   9. Tests en `tests/Feature/{Modulo}/` según la política de "Tests" de `ai/context/architecture/backend.md`, con los datos creados por la factory

4. Validar cada archivo contra el checklist de abajo antes de entregarlo.

---

## Checklist

- [ ] El nombre de la tabla usa prefijo, español y formato singular.
- [ ] El modelo extiende `Authenticatable` si es un usuario, `Model` en cualquier otro caso.
- [ ] El `$fillable` lista solo los campos editables (nunca `id`, `created_at`, `updated_at`).
- [ ] El controller inyecta el Service por constructor con `private readonly`.
- [ ] El controller no contiene lógica de negocio.
- [ ] El controller devuelve `JsonResponse`, salvo las descargas de archivos (ver "Descargas de archivos" en `context/architecture/backend.md`).
- [ ] El Form Request `authorize()` retorna `true`.
- [ ] Si el módulo es listable, `page`, `per_page` (tope 100), `search` y los filtros se validan en un `IndexRequest`; el Controller no lee parámetros con `request()`.
- [ ] El Resource coincide con la interfaz TypeScript del frontend.
- [ ] El Service usa los Traits `Paginable` y `Search` si el módulo es listable.
- [ ] Las rutas del módulo viven en la carpeta `routes/api/{modulo}/` (aunque tenga un solo archivo).
- [ ] Controller, Requests, Resource y Service están en la subcarpeta `{Modulo}/` de su capa, con el namespace correspondiente; el modelo queda en `app/Models/`.
- [ ] Se respetan las "Reglas entre módulos" de `context/architecture/backend.md`: lo que se necesite de otro módulo se pide a su Service.
- [ ] El Service no lee `Auth` ni `auth()`: si necesita al usuario que ejecuta la acción, el Controller se lo pasa como parámetro.
- [ ] `tests/Unit/ArquitecturaTest.php` pasa.
- [ ] Cada endpoint tiene los tests de la política de "Tests" de `context/architecture/backend.md`.
- [ ] El modelo usa `HasFactory` y tiene su factory en `database/factories/`; los tests crean sus datos con ella.
- [ ] `./vendor/bin/phpstan analyse --memory-limit=1G` no reporta errores.
- [ ] Ninguna ruta usa `withoutMiddleware('auth:api')` salvo que el requerimiento pida explícitamente que sea pública; si lo pide, la ruta se agrega a `tests/rutas_publicas.php` con un comentario de por qué es pública.
- [ ] Los errores esperados se lanzan con `ReglaNegocioException` o `ApiException`; no hay `try/catch` ni `response()->json` de error en Controller o Service.
- [ ] El Resource declara `@mixin {Modelo}` en su PHPDoc (documentación de la API).
- [ ] `php artisan scramble:analyze` no reporta advertencias del módulo.
- [ ] Correos, integraciones externas, reportes o lotes se delegan a un Job (`ai/workflows/backend/create-job.md`).
- [ ] Se incluye la ruta `POST /{modulo}/{id}` para soportar updates multipart.
- [ ] Los parámetros de id de las rutas usan `->whereNumber()`, y los campos únicos del `UpdateRequest` usan `Rule::unique()->ignore()` (ver "Validación (Form Requests)" en `context/architecture/backend.md`).

---

## Restricciones

- No crear lógica de negocio en los Controllers.
- No usar `any` ni arrays sin tipar en los Resources.
- No crear nuevas instancias de la conexión de base de datos.
- No modificar archivos fuera de los listados en el proceso.
