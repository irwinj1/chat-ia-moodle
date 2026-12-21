# AGENTS.md

Instrucciones para asistentes de IA que trabajen en este repositorio. Codex (ChatGPT) lee este archivo directamente; Claude lo carga desde `CLAUDE.md` y Gemini desde `GEMINI.md`.

## Proyecto

Monorepo con frontend Vue 3 y backend Laravel 13.

| App              | Stack                                                         |
|------------------|---------------------------------------------------------------|
| `apps/frontend`  | Vue 3 + TypeScript + Vuetify 4 + Pinia + TanStack Query v5    |
| `apps/backend`   | Laravel 13 (PHP 8.3) + PostgreSQL 16 + JWT (`tymon/jwt-auth`) |
| Raíz             | pnpm workspaces + Turborepo, Husky + commitlint               |

**Versión de la plantilla:** `v1.6.1`. La cambia el parche de cada versión (`ai/workflows/actualizar-plantilla.md`); en un proyecto no se edita a mano.

## Antes de escribir código

1. Lee `ai/agents/master.md`: indica qué kit, agente y workflow usar según la tarea.
2. Lee la arquitectura de la app que vas a modificar:
   - Backend → `ai/context/architecture/backend.md`
   - Frontend → `ai/context/architecture/frontend.md`
3. Usa el módulo **usuarios** como referencia de implementación:
   - Backend: `MntUsuario`, `UsuarioService`, `UsuarioController`, `Http/Requests/Usuario/`, `UsuarioResource`.
   - Frontend: `apps/frontend/src/modules/users/`.
4. Si el proyecto tiene archivos en `ai/proyecto/`, léelos: documentan sus módulos, integraciones y excepciones a las reglas de la plantilla.

La documentación de `ai/` tiene prioridad sobre el conocimiento general del modelo. Si el código y la documentación se contradicen, señálalo antes de continuar.

Las referencias `ADR-XXX` apuntan a las decisiones del repositorio del estándar arquitectónico, que no forma parte de este repositorio. La regla que aplica ya está escrita en `ai/`; no hace falta abrir el ADR para cumplirla.

## Documentación de la plantilla y del proyecto

- `AGENTS.md`, `ai/` y los `apps/*/README.md` vienen de la plantilla y se actualizan con sus versiones (`ai/workflows/actualizar-plantilla.md`). En un proyecto no se editan, salvo la descripción de "Proyecto" y la "Rama base" de este archivo.
- El repositorio de la plantilla se reconoce porque la "Rama base" de este archivo (sección "Ramas") es `template-v1`. Ahí `ai/`, `AGENTS.md` y los `apps/*/README.md` se editan directamente y `ai/proyecto/` solo tiene su README; con cualquier otra rama base, el repositorio es un proyecto. Un proyecto nuevo define su rama base en su commit inicial (`ai/workflows/crear-proyecto.md`).
- Lo propio del proyecto va en `ai/proyecto/` (ver su `README.md`). Una regla de la plantilla que el proyecto aplica distinto va en `ai/proyecto/excepciones.md`, con el motivo; si la mejora sirve a todos los proyectos, se propone en la plantilla.
- Si un proyecto corrige código base que viene de la plantilla ("Qué es de quién" en `ai/workflows/actualizar-plantilla.md`), la corrección se mantiene, se propone en la plantilla y el mensaje del commit o la descripción del MR lo dice; no va en `excepciones.md`. Solo si la corrección contradice algo escrito en `ai/`, esa diferencia se anota en `ai/proyecto/excepciones.md` hasta que llegue la versión que la trae, y se borra al actualizar.

## Reglas clave

- **Reutiliza antes de crear**: busca en `shared/` (frontend) y en `app/Traits/` y los Services del módulo (backend) antes de escribir algo nuevo; no dupliques fórmulas ni cálculos. Ver `ai/context/conventions/reuse.md`.
- **Backend en capas**: Controller (delgado) → Service (lógica de negocio) → Model. Validación en `FormRequest`, salida en `Resource`.
- **Capas por módulo**: Controllers, Requests, Resources y Services van en una subcarpeta por módulo (`app/Services/Usuario/UsuarioService.php`); Models quedan planos. Un módulo usa otro solo a través de sus Services y no escribe tablas `mnt_*` ajenas. `tests/Unit/ArquitecturaTest.php` lo verifica. Ver "Organización por módulo" en `ai/context/architecture/backend.md`.
- **Rutas por módulo**: cada módulo tiene su carpeta `routes/api/<modulo>/` (aunque tenga un solo archivo); `routes/api.php` las carga solas. Todo queda protegido con `auth:api`; una ruta pública se marca explícitamente con `->withoutMiddleware('auth:api')`. No agregues rutas en `api.php`.
- **Errores**: no construyas respuestas de error en Controllers ni Services. Lanza `ReglaNegocioException` (422) o `ApiException`; `ApiExceptionHandler` arma el contrato `{ status, codigo, message, errors? }`. Los mensajes de error van **sin punto final**.
- **Documentación de la API**: Scramble la genera desde el código en `/docs/api`. No uses anotaciones `@OA`. Los Resources llevan `@mixin` del modelo. No se agregan `@throws` para la documentación.
- **Caché y colas**: usa las fachadas `Cache` y `Queue`, no `Redis::`. Redis es opcional (perfil `redis` de Docker); por defecto todo usa la base de datos.
- **Integraciones externas**: el código que habla con un proveedor externo va en `integrations/` (backend: `app/Integrations/<Proveedor>/`; frontend: `src/modules/<modulo>/integrations/<proveedor>/`) detrás de un contrato; Services y composables orquestan, no implementan el transporte. `apps/` es para lo que se despliega y `packages/` para lo que comparten varias apps del monorepo. Ver `ai/context/architecture/integraciones.md`.
- **Procesamiento diferido (ADR-015)**: correos, integraciones externas, reportes y lotes van en un Job (`app/Jobs/`, sufijo `Job`) despachado desde el Service; el Job delega en un Service y debe ser idempotente. Ver `ai/workflows/backend/create-job.md`.
- **Base de datos**: tablas en español, singular y con prefijo (`mnt_usuario`); modelo con el mismo prefijo en PascalCase (`MntUsuario`). Ver `ai/context/glossary.md`.
- **Contrato de API**: las respuestas respetan el formato documentado en la arquitectura del backend (los listados paginados devuelven `{ data, total }`).
- **Frontend por módulos**: la lógica de negocio vive en `src/modules/<modulo>/`; cada vista principal declara `meta: { layout: 'Dashboard' }`.
- **Componentes base frontend**: usa `<AppDataTable>`, `<AppDialog>`, `<AppFormDialog>` y `<AppInputWrapper>` sin importarlos explícitamente; verifica sus firmas reales en `ai/context/patterns/vue-component.md`.
- **Router frontend**: toda ruta lleva `name` (el guard autoriza por nombre); el acceso y el menú salen solo de `allowedRoutes` enviadas por el backend, sin filtros locales paralelos.
- **Idioma**: español para el dominio (tablas, entidades, mensajes); inglés para código técnico.
- **Seguridad frontend**: no uses `v-html` con datos que provengan del usuario o de la API; el token JWT vive en `localStorage` y un XSS podría robarlo. Usa interpolación `{{ }}`, que Vue escapa.
- No modifiques archivos `.env` ni subas secretos; los valores por defecto viven en `.env.example`.
- El monorepo usa pnpm: no ejecutes `npm install` ni subas un `package-lock.json`.
- Las notas personales no van en el `.gitignore` versionado: exclúyelas en `.git/info/exclude`.

## Comandos

```bash
docker compose up -d --build                                  # levantar todo (frontend :5173, API :8000)
docker compose exec backend php artisan test                  # tests backend
docker compose exec backend bash tests/pgsql.sh               # tests backend contra PostgreSQL (SQL crudo, Search, migraciones; ver "Tests" en backend.md)
docker compose exec backend php artisan migrate:fresh --seed  # reiniciar BD
docker compose exec backend php artisan scramble:analyze      # advertencias de la documentación API
docker compose exec backend ./vendor/bin/phpstan analyse --memory-limit=1G  # análisis estático backend (Larastan, nivel 5)
pnpm --filter @monorepo/frontend type-check                   # type-check frontend
pnpm --filter @monorepo/frontend lint:check                   # lint frontend (o 'lint' con auto-fix)
pnpm --filter @monorepo/frontend test                         # tests frontend
```

Valida con type-check, lint, tests, PHPStan y `scramble:analyze` antes de dar una tarea por terminada.

## Ramas

- **Rama base:** `template-v1`. Es el único lugar donde se define: si la rama base cambia, se cambia aquí. Cada proyecto creado desde la plantilla pone aquí la suya (por ejemplo `dev`).
- Nunca se trabaja directo en la rama base; los cambios entran por MR.
- Rama de trabajo: una nueva por cambio, con el prefijo del tipo de commit (`feat/`, `fix/`, `refactor/`, `chore/`…), o la rama personal, actualizada antes con la base (`git pull origin <rama-base>`).
- El prompt de auditoría compara la rama de trabajo contra la rama base: los cambios tienen que estar en commits.

## Commits

Conventional Commits (validado por commitlint): `type(scope): descripción`.
Tipos: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.
Usa `feat` cuando el cambio agrega funcionalidad (endpoints, pantallas, reglas nuevas), aunque nazca de una observación; `fix` es para corregir un comportamiento existente.
