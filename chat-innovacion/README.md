# chat-innovacion

Plataforma de chat con agentes de IA de la Secretaría de Innovación. Los usuarios se autentican, eligen un modelo y un agente según los permisos que tengan asignados, y conversan con respuestas en streaming. Los modelos se consumen a través del proxy institucional compatible con OpenAI y el historial se guarda en PostgreSQL.

Creado desde la plantilla `monorepo-vue-laravel` v1.6.1. Las reglas de arquitectura y los workflows viven en `AGENTS.md` y `ai/`; lo propio de este proyecto se documenta en `ai/proyecto/`.

# Arquitectura del Proyecto

## Stack

| Capa       | Tecnología                              |
|------------|-----------------------------------------|
| Frontend   | Vue 3 + TypeScript + Vuetify 4          |
| State      | Pinia + TanStack Query v5               |
| Backend    | Laravel 13 (PHP 8.4) + PostgreSQL 16    |
| Mono-repo  | pnpm workspaces + Turborepo             |
| Linting    | ESLint + Prettier                       |
| Git hooks  | Husky v9 + commitlint + lint-staged     |

## Principios

- Cada app en `apps/` funciona de forma independiente
- La raíz solo contiene tooling compartido (husky, lint, turbo)
- Shared packages en `packages/` para reutilización entre apps
- Conventional Commits obligatorio en todo el repo

## Estructura

- `apps/frontend` — Vue 3 + TypeScript + Vuetify
- `apps/backend` — Laravel 13 (PHP)
- `packages/ts-config` — Configuración TypeScript compartida
- `ai/` — Contexto, agentes y workflows para asistentes de IA
- `ai/proyecto/` — Documentación propia de chat-innovacion
- `AGENTS.md` — Instrucciones para IA (Codex/ChatGPT lo lee directo; `CLAUDE.md` y `GEMINI.md` lo importan)

## Requisitos

| Para…                         | Necesitas                                  |
|-------------------------------|--------------------------------------------|
| Levantar todo con Docker      | Docker Desktop (con Docker Compose v2)     |
| Git hooks (commits y push)    | Node.js >= 20.x y pnpm 9.x (`corepack enable`) |
| Trabajar sin Docker (opcional)| PHP >= 8.4, Composer 2.x y PostgreSQL 16 (con la extensión `unaccent`, que viene en el paquete `contrib`) |

# Primeros pasos (equipo)

## 1. Clonar el repositorio

```bash
git clone -b dev https://gitlab.egob.sv/dsanchez/chat-innovacion.git
cd chat-innovacion
```

La rama base es `dev`: nunca se trabaja directo sobre ella, cada cambio entra por MR desde una rama propia (`feat/`, `fix/`, `refactor/`…).

> **En Windows:** ejecuta `git config --global core.autocrlf input` antes de clonar. El repositorio guarda los archivos con LF (ver `.gitattributes` de la raíz); sin esa opción Git los escribe con CRLF y los hooks de Husky dejan de ejecutarse.

## 2. Instalar dependencias del host (activa los git hooks)

```bash
pnpm install
```

Aunque uses Docker, este paso es necesario: instala Husky, commitlint y lint-staged, que validan cada commit.

## 3. Levantar el entorno con Docker

```bash
docker compose up -d --build
```

La primera vez el backend crea `apps/backend/.env` desde `.env.example`, genera `APP_KEY` y `JWT_SECRET`, ejecuta migraciones y seeders. En arranques posteriores conserva las claves.

En cada arranque el backend también ejecuta `composer install`: si se agrega una dependencia nueva, basta con reiniciar (`docker compose restart backend`) para instalarla.

| Servicio  | URL                       |
|-----------|---------------------------|
| Frontend  | http://localhost:5173     |
| API       | http://localhost:8000/api |
| Docs API  | http://localhost:8000/docs/api (Scramble, solo en `APP_ENV=local`) |
| PostgreSQL| localhost:5432 (`monorepo_db` / `monorepo_user` / `secret`) |

Usuario de prueba (seeder): `admin@demo.com` / `password`.

**Documentación de la API** (http://localhost:8000/docs/api): se genera sola desde el código. Para probar endpoints protegidos, ejecuta `Auth → login`, copia el `token` de la respuesta y pégalo en el campo *Bearer token* del endpoint. El JSON OpenAPI está en `/docs/api.json` (importable en Postman/Insomnia).

> Las credenciales de prueba son **solo para desarrollo local**. Las crea `apps/backend/database/seeders/MntUsuarioSeeder.php` junto con 12 usuarios de ejemplo; hay que cambiarlas o eliminarlas antes de desplegar.

Comandos útiles:

```bash
docker compose logs -f backend          # ver logs del backend
docker compose exec backend php artisan migrate:fresh --seed   # reiniciar la BD
docker compose down                     # detener
docker compose down -v                  # detener y borrar datos de la BD
```

> El hot-reload del frontend funciona dentro de Docker (polling activado). Si cambias `package.json`, `vite.config.ts` o `composer.json`, reconstruye con `docker compose up -d --build`.

### Redis (opcional)

Por defecto la caché, las colas y la lista negra de tokens JWT usan la base de datos; **no hace falta Redis**.
Actívalo solo si el proyecto lo necesita (colas con mucho volumen, bloqueos distribuidos, varias instancias del backend):

1. Levantarlo junto con el resto:

   ```bash
   docker compose --profile redis up -d
   ```

2. En `apps/backend/.env`, cambiar lo que vaya a usar Redis:

   ```env
   CACHE_STORE=redis        # caché y lista negra de JWT
   QUEUE_CONNECTION=redis   # colas
   ```

3. Reiniciar el backend: `docker compose restart backend`.

- No publica puerto al host (no choca con otro Redis local); para inspeccionarlo: `docker compose exec redis redis-cli`.
- Si cambias `QUEUE_CONNECTION`, reinicia también el worker (ver la sección siguiente).
- Si configuras `CACHE_STORE=redis` sin levantar el perfil, las operaciones que usan caché (p. ej. el logout) responden `500 ERROR_INTERNO` y el log muestra `getaddrinfo for redis failed`.

### Colas y tareas programadas (opcional)

Los Jobs (correos, reportes, integraciones) se guardan en una cola y **no se ejecutan hasta que haya un worker**. Actívalo cuando el proyecto tenga su primer Job o tarea programada:

```bash
docker compose --profile queue up -d
```

Levanta dos servicios:

- `queue`: worker que procesa los Jobs. En desarrollo usa `queue:listen`, así que los cambios en el código se aplican sin reiniciarlo. Reintenta hasta 3 veces; los fallos definitivos se ven con `docker compose exec backend php artisan queue:failed`.
- `scheduler`: ejecuta las tareas de `routes/console.php`. Siempre una sola instancia.

Más workers para más volumen: `docker compose --profile queue up -d --scale queue=3`.
Con Redis: `docker compose --profile queue --profile redis up -d` y `QUEUE_CONNECTION=redis`.

### Varios proyectos en la misma máquina

Los contenedores se llaman `monorepo_*` y usan los puertos 5432, 8000 y 5173. Si ya tienes otro proyecto de la misma plantilla corriendo, crea un `compose.override.yml` personal (ignorado por git) con otros nombres y puertos; no se edita `docker-compose.yml`:

```yaml
services:
  postgres:
    container_name: chat_postgres
    ports: !override ["55432:5432"]
  backend:
    container_name: chat_backend
    ports: !override ["8001:8000"]
  frontend:
    container_name: chat_frontend
    ports: !override ["5174:5173"]
```

## 4. Variables de entorno

Cada app tiene su propio `.env` (no hay `.env` en la raíz):

- `apps/backend/.env` — se crea automáticamente en Docker. La app servida lee **este archivo**, así que la configuración del backend se cambia aquí (no en `docker-compose.yml`).
  Variables clave del backend (valores por defecto en `apps/backend/.env.example`):

  | Variable | Valor | Para qué |
  |---|---|---|
  | `APP_TIMEZONE` | `America/El_Salvador` | Hora con la que se guardan y calculan las fechas |
  | `APP_LOCALE` | `es` | Mensajes de validación en español (`lang/es`) |
  | `JWT_TTL` | `60` | Minutos de vigencia del access token antes de renovarse en segundo plano |
  | `JWT_REFRESH_TTL` | `10080` | Minutos (7 días) durante los que un token vencido aún puede renovarse |
  | `JWT_BLACKLIST_GRACE_PERIOD` | `15` | Segundos de gracia para peticiones concurrentes durante un refresh |
  | `CACHE_STORE` / `QUEUE_CONNECTION` | `database` | Cambiar a `redis` solo si se levanta el perfil `redis` |

  > Si ya tenías un `apps/backend/.env` de una versión anterior, no se actualiza solo: agrega estas variables o bórralo y reinicia el backend (`docker compose restart backend`) para que se regenere.

- `apps/frontend/.env` — solo necesario sin Docker (`cp apps/frontend/.env.example apps/frontend/.env`). En Docker, `VITE_API_URL` se define en `docker-compose.yml`.

## 5. (Opcional) Trabajar sin Docker

```bash
# Backend
cd apps/backend
cp .env.example .env      # cambiar DB_HOST=127.0.0.1 y credenciales locales
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve

# Frontend (otra terminal, desde la raíz)
cp apps/frontend/.env.example apps/frontend/.env
pnpm dev:frontend
```

# Desarrollo

## Comandos del frontend

```bash
cd apps/frontend
pnpm dev
pnpm build
pnpm test
pnpm type-check
pnpm lint
```

## Crear módulos nuevos

La plantilla incluye un módulo de ejemplo completo (`usuarios`) que sirve de referencia:

- Backend: `Controller` → `Service` → `Model`, con `FormRequest` y `Resource` (`apps/backend/app/`).
- Frontend: `apps/frontend/src/modules/users/`.

## Trabajar con IA (Claude, Gemini, ChatGPT)

Las reglas del proyecto para asistentes de IA están en `AGENTS.md` y se cargan solas al abrir el repositorio:

| Herramienta                           | Archivo que lee                                                              |
|---------------------------------------|------------------------------------------------------------------------------|
| Claude Code                           | `CLAUDE.md` → importa `AGENTS.md`                                            |
| Gemini (CLI / Code Assist)            | `GEMINI.md` → importa `AGENTS.md`                                            |
| Codex (ChatGPT)                       | `AGENTS.md`                                                                  |
| Chat web de ChatGPT, Claude o Gemini  | No lee el repo: adjunta `AGENTS.md` o pégalo en las instrucciones del proyecto |

Desde ahí, `ai/agents/master.md` dirige cada tarea a su workflow:

- Backend: `ai/backend.md` → `ai/workflows/backend/create-module.md`
- Frontend: `ai/frontend.md` → `ai/workflows/frontend/*`

Ejemplo de petición: *"Crea el módulo backend y frontend de `agente` con nombre, descripción y prompt de sistema siguiendo `ai/agents/master.md`"*.

Lo propio de este proyecto (módulos, integraciones, excepciones a las reglas) se documenta en `ai/proyecto/`; el resto de `ai/` viene de la plantilla y no se edita aquí.

## Actualizar a una versión nueva de la plantilla

Se aplica la diferencia entre dos tags de la plantilla como un parche en un solo commit, sin traer su historial. Los pasos están en `ai/workflows/actualizar-plantilla.md`; la versión de partida está en `AGENTS.md`.

## Commits

Este proyecto usa [Conventional Commits](https://www.conventionalcommits.org/) (validado por commitlint).

Formato: `type(scope): descripción`

Tipos permitidos: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.

Hooks activos:

- `pre-commit`: ESLint + Prettier sobre archivos del frontend en stage.
- `pre-push`: `type-check` del frontend y, si la rama trae cambios en `apps/backend`, PHPStan (Larastan, nivel 5). PHPStan necesita el contenedor `backend` corriendo: si no lo está, el push se bloquea.
