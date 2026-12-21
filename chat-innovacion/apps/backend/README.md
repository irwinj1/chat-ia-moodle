# Backend (Laravel 13 + JWT)

API REST consumida por `apps/frontend`. Ver el `README.md` de la raíz para levantar el entorno.

## Estructura

| Carpeta                     | Responsabilidad                                 |
|-----------------------------|-------------------------------------------------|
| `app/Http/Controllers/Api`  | Controladores delgados: reciben la petición y delegan |
| `app/Http/Requests`         | Validación de entrada (`FormRequest`)           |
| `app/Http/Resources`        | Transformación de respuestas                    |
| `app/Services`              | Lógica de negocio                               |
| `app/Models`                | Modelos Eloquent                                |
| `app/Traits`                | Reutilización (`Paginable`, `Search`)           |
| `routes/api.php`            | Maestro de rutas: carga `routes/api/*/` dentro de `auth:api` (protegido por defecto) |
| `routes/api/<modulo>/`      | Una carpeta de rutas por módulo (`auth/`, `usuarios/`); lo público usa `withoutMiddleware('auth:api')` |
| `lang/es/`                  | Traducciones en español (validación, auth, paginación); `APP_LOCALE=es` |
| `app/OpenApi/`              | Extensión de Scramble que documenta los errores con el contrato de la API |
| `app/Exceptions/`           | `ApiExceptionHandler` (contrato de error único), `ApiException`, `ReglaNegocioException` |

Módulo de referencia: **usuarios** (`UsuarioController`, `UsuarioService`, `MntUsuario`).

## Autenticación

JWT con `tymon/jwt-auth`:

- `POST /api/auth/login` — `{ email, password }`
- `POST /api/auth/refresh` — pública; recibe el token (aunque esté vencido) en `Authorization: Bearer <token>` y devuelve uno nuevo, dentro de `JWT_REFRESH_TTL`
- `POST /api/auth/logout` — requiere `Authorization: Bearer <token>`

Esta es la autenticación de la plantilla. Un proyecto que la cambia (por ejemplo, otro proveedor de inicio de sesión) no edita este archivo: documenta la suya en `ai/proyecto/backend.md` y la resume en el `README.md` de la raíz.

## Comandos frecuentes (Docker)

```bash
docker compose exec backend php artisan migrate
docker compose exec backend php artisan migrate:fresh --seed
docker compose exec backend php artisan test
docker compose exec backend bash tests/pgsql.sh            # contra PostgreSQL, en la base monorepo_test
docker compose exec backend php artisan route:list
docker compose exec backend php artisan scramble:analyze   # advertencias de la documentación API
docker compose exec backend php artisan scramble:export    # exporta api.json (OpenAPI)
docker compose --profile queue up -d                       # worker de colas y scheduler (opcional)
docker compose exec backend php artisan queue:failed       # jobs que fallaron 3 veces
docker compose --profile redis up -d                       # levanta Redis (opcional)
```
