# Manual de Despliegue — Stack Completo (Ollama + LiteLLM Proxy + Chat Innovación)

Este manual explica paso a paso cómo levantar por separado y conectar de forma segura los dos stacks del proyecto:

1. **`ollama-litellm/`** — Gateway de inferencia local (**Ollama** + **LiteLLM Proxy** + **SearXNG** de búsqueda web + PostgreSQL dedicado de gobernanza).
2. **`chat-innovacion/`** — Plataforma de chat con búsqueda web y fuentes, motor educativo de agentes, workspace privado, Moodle, colas largas, Redis y sandbox aislado Tipo C.

---

## 1. Arquitectura de contenedores y redes

```text
                         [ Navegador / Usuario ]
                           │                 │
             http://localhost:5174    http://localhost:8001/api
                           ▼                 ▼
┌─────────────────── Stack: chat-innovacion ───────────────────┐
│                                                              │
│  [ frontend (Vue 3) ]     [ backend (Nginx + PHP-FPM 8.4) ]  │
│                                  │         │         │       │
│            (red: default) ───────┼────┐    │         │       │
│                                  ▼    ▼    │         │       │
│                           [ postgres ][redis]        │       │
│                                                      │       │
│  [ queue (worker 300s) ] ────────────────────────────┤       │
│  [ scheduler ]                                       │       │
│                                                      │       │
│          (red: sandbox_internal — internal: true)    │       │
│                                  │                   │       │
│                                  ▼                   │       │
│                      [ sandbox (Python :9090) ]      │       │
└──────────────────────────────────────────────────────┼───────┘
                                                       │
                    (red compartida: ia_gateway_net)   │  http://litellm:4000/v1 (Bearer <sk-...>)
                                                       │  http://searxng:8080/search (JSON interno)
                                                       ▼
┌─────────────────── Stack: ollama-litellm ────────────────────┐
│                                                              │
│  http://127.0.0.1:4000/ui ──► [ litellm (:4000) ] ◄──► [ searxng (:8080) ]
│  (Admin UI y API solo loopback)     │        │          (sin puerto al host)
│                                     │        │               │
│      (red: ia_litellm_db_internal) ─┘        └─ (red: ia_ollama_internal)
│                   ▼                                   ▼      │
│         [ litellm_db (:5432) ]              [ ollama (:11434) ]
│        (sin puerto al host)                 (sin puerto al host)
└──────────────────────────────────────────────────────────────┘
```

### Principios de seguridad activos
- **Ollama nunca expone el puerto `11434` al host** ni a la red de `chat-innovacion`; solo **LiteLLM** puede llamarlo por `ia_ollama_internal`.
- **PostgreSQL de LiteLLM (`litellm_db`) vive aislado en `ia_litellm_db_internal`**, separado de la base de datos institucional de Laravel y sin puerto publicado al host.
- **SearXNG (`ia_searxng`) nunca publica puertos al host:** solo atiende consultas internas desde LiteLLM y `chat-innovacion` dentro de `ia_gateway_net`, y el backend sanitiza URLs (`http/https`) y texto antes de pasarlos al modelo o al navegador.
- **Laravel nunca llama directamente a Ollama:** únicamente consume `http://litellm:4000/v1` autenticándose con `Authorization: Bearer <Virtual Key>`.
- **Admin UI y API de LiteLLM solo en loopback (`127.0.0.1:4000`):** no queda expuesto en la red local ni en Internet.
- **Sandbox Tipo C (`sandbox_internal`):** contenedor Python no-root, solo lectura, sin Docker socket, sin capacidades Linux y sin salida a Internet.

---

## 2. Requisitos previos

- **Docker Engine / Docker Desktop** con **Docker Compose v2** (`docker compose version`).
- **Recursos recomendados:**
  - CPU: mínimo 4 vCPU y 8–16 GB de RAM (modelos cuantizados 3B–8B).
  - GPU (opcional): GPU NVIDIA + **NVIDIA Container Toolkit**.
- **Puertos locales libres:** `5174` (Frontend), `8001` (Backend API), `15432` (PostgreSQL de Laravel), `4000` (LiteLLM Admin UI y API en `127.0.0.1`).

---

## 3. Paso 1 — Levantar el stack independiente `ollama-litellm/`

> **Importante:** Levanta **siempre primero** `ollama-litellm/` porque es quien crea la red Docker compartida `ia_gateway_net` que usará `chat-innovacion`.

### 3.1. Crear `.env` y generar los secretos de LiteLLM y SearXNG

```bash
cd ollama-litellm
cp .env.example .env
```

Genera las claves secretas:

- **Linux / macOS / Git Bash:**
  ```bash
  echo "LITELLM_MASTER_KEY=sk-$(openssl rand -hex 24)"
  echo "LITELLM_SALT_KEY=sk-salt-$(openssl rand -hex 24)"
  echo "LITELLM_DB_PASSWORD=$(openssl rand -hex 16)"
  echo "LITELLM_UI_PASSWORD=$(openssl rand -hex 16)"
  echo "SEARXNG_SECRET=$(openssl rand -hex 32)"
  ```
- **Windows PowerShell:**
  ```powershell
  "LITELLM_MASTER_KEY=sk-" + (-join ((1..24) | ForEach-Object { '{0:x2}' -f (Get-Random -Max 256) }))
  "LITELLM_SALT_KEY=sk-salt-" + (-join ((1..24) | ForEach-Object { '{0:x2}' -f (Get-Random -Max 256) }))
  "LITELLM_DB_PASSWORD=" + (-join ((1..16) | ForEach-Object { '{0:x2}' -f (Get-Random -Max 256) }))
  "LITELLM_UI_PASSWORD=" + (-join ((1..16) | ForEach-Object { '{0:x2}' -f (Get-Random -Max 256) }))
  "SEARXNG_SECRET=" + (-join ((1..32) | ForEach-Object { '{0:x2}' -f (Get-Random -Max 256) }))
  ```

Edita `ollama-litellm/.env` y pega esos valores. Debe incluir la configuración de SearXNG además de Ollama y LiteLLM:

```env
OLLAMA_IMAGE=ollama/ollama:0.40.23
LITELLM_IMAGE=ghcr.io/berriai/litellm-database:main-v1.80.11-stable
LITELLM_DB_IMAGE=postgres:16-alpine
SEARXNG_IMAGE=searxng/searxng:latest

LITELLM_HOST_PORT=4000
LITELLM_MASTER_KEY=sk-<CLAVE_GENERADA>
LITELLM_SALT_KEY=sk-salt-<CLAVE_GENERADA>
LITELLM_DB_USER=litellm
LITELLM_DB_PASSWORD=<PASSWORD_GENERADO>
LITELLM_DB_NAME=litellm
LITELLM_UI_USERNAME=admin
LITELLM_UI_PASSWORD=<PASSWORD_GENERADO>

OLLAMA_KEEP_ALIVE=5m
OLLAMA_NUM_PARALLEL=1
OLLAMA_MAX_LOADED_MODELS=1

# Búsqueda web interna (SearXNG)
SEARXNG_SECRET=<SECRETO_HEX_64_CARACTERES>
```

En producción fija también el tag o digest exacto de `LITELLM_IMAGE`, `OLLAMA_IMAGE`, `SEARXNG_IMAGE` y `LITELLM_DB_IMAGE`.

> **Importante:** `LITELLM_SALT_KEY` cifra los secretos en la base de datos de LiteLLM y **no debe cambiarse** una vez inicializada la base de datos.

### 3.2. Arrancar Ollama, SearXNG, PostgreSQL de LiteLLM y LiteLLM Proxy

```bash
# Modo CPU
docker compose up -d

# Modo GPU NVIDIA
docker compose -f docker-compose.yml -f docker-compose.gpu.yml up -d
```

Verifica contenedores y red compartida:

```bash
docker compose ps
docker network inspect ia_gateway_net --format '{{.Name}}'
```

### 3.3. Descargar los modelos aprobados en Ollama

Los modelos deben coincidir con `ollama-litellm/config/litellm/config.yaml` (donde se exponen con el prefijo `ollama/<modelo>`):

```bash
docker compose exec ollama ollama pull qwen2.5:7b
docker compose exec ollama ollama list
```

---

## 4. Paso 2 — Configurar LiteLLM y crear las Virtual Keys

1. Abre **`http://127.0.0.1:4000/ui`** e inicia sesión con `LITELLM_UI_USERNAME` y `LITELLM_UI_PASSWORD`.
2. Verifica en **Models** que los modelos configurados (`ollama/qwen2.5:7b`, `ollama/llama3.1:8b`, etc.) apunten a `ollama_chat/<modelo>` contra `http://ollama:11434`.
3. En **Virtual Keys** (o mediante `POST http://127.0.0.1:4000/key/generate` usando `LITELLM_MASTER_KEY`) crea:
   - **Virtual Key de catálogo (`AI_PROXY_API_KEY`):** con `models` restringido a los modelos aprobados (ej. `["ollama/qwen2.5:7b"]`).
   - **Virtual Key personal por docente:** con presupuesto (`max_budget`), límites de tasa (`rpm_limit` / `tpm_limit`) y `models` permitidos.
   - **Nunca** uses `LITELLM_MASTER_KEY` como `AI_PROXY_API_KEY` ni como clave de un docente.
4. Prueba rápida contra LiteLLM (modelos y búsqueda web vía SearXNG):
   ```bash
   curl -s http://127.0.0.1:4000/v1/models -H "Authorization: Bearer <VIRTUAL_KEY_DE_CATALOGO>"

   curl -s -X POST http://127.0.0.1:4000/v1/search/litellm-searxng \
     -H "Authorization: Bearer <VIRTUAL_KEY_DE_CATALOGO>" \
     -H "Content-Type: application/json" \
     -d '{"query":"ultima version de laravel","max_results":3}'
   ```

---

## 5. Paso 3 — Configurar y levantar `chat-innovacion/` conectado a `ollama-litellm/`

```bash
cd ../chat-innovacion
cp apps/backend/.env.example apps/backend/.env
```

Edita `apps/backend/.env` y configura las variables clave:

```env
# Conexión al gateway LiteLLM (docker-compose.gateway.yml fija AI_PROXY_BASE_URL en el contenedor)
AI_PROXY_BASE_URL=http://litellm:4000/v1
AI_PROXY_API_KEY=<VIRTUAL_KEY_DE_CATALOGO>
AI_PROXY_REQUIRE_USER_VIRTUAL_KEY=false
AI_OLLAMA_MAX_CONCURRENCY=2

# Búsqueda web actualizada (conectada a SearXNG en `ia_gateway_net`, con respaldo DuckDuckGo)
# Proveedores admitidos: searxng, litellm, duckduckgo, tavily, brave. Respaldo: duckduckgo o none.
WEB_SEARCH_ENABLED=true
WEB_SEARCH_PROVIDER=searxng
WEB_SEARCH_FALLBACK_PROVIDER=duckduckgo
WEB_SEARCH_SEARXNG_URL=http://searxng:8080
WEB_SEARCH_LITELLM_TOOL=litellm-searxng
WEB_SEARCH_TIMEOUT=10
WEB_SEARCH_MAX_RESULTS=5
WEB_SEARCH_MAX_SNIPPET_CHARS=400
# Opcionales si usas proveedor externo en lugar de SearXNG:
# WEB_SEARCH_TAVILY_API_KEY=
# WEB_SEARCH_BRAVE_API_KEY=

# Redis para caché, colas y locks de concurrencia Ollama
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

# Sandbox aislado Tipo C (usa un token secreto fuerte)
SANDBOX_ENABLED=true
SANDBOX_BASE_URL=http://sandbox:9090
SANDBOX_TOKEN=<TOKEN_SECRETO_SANDBOX>

# Instancias Moodle autorizadas (URL HTTPS real)
MOODLE_INSTANCES='{"principal":"https://moodle.tu-institucion.edu"}'

# CORS alineado al frontend en Docker
CORS_ALLOWED_ORIGINS=http://localhost:5174
```

### Arrancar el stack completo de `chat-innovacion`

- **Desarrollo / Staging local (conectado a `ollama-litellm`):**
  ```bash
  SANDBOX_TOKEN=<TOKEN_SECRETO_SANDBOX> \
  docker compose \
    -f docker-compose.yml \
    -f docker-compose.gateway.yml \
    --profile redis \
    --profile queue \
    --profile sandbox \
    up -d --build
  ```
- **Producción endurecida (conectado a `ollama-litellm`):**
  ```bash
  SANDBOX_TOKEN=<TOKEN_SECRETO_PRODUCCION> \
  docker compose \
    -f docker-compose.yml \
    -f docker-compose.prod.yml \
    -f docker-compose.gateway.yml \
    --profile redis \
    --profile queue \
    --profile sandbox \
    up -d --build
  ```
- **Sin el gateway local (usando el proxy institucional externo `https://proxyia.egob.sv/v1`):**
  Omite `-f docker-compose.gateway.yml`:
  ```bash
  docker compose --profile redis --profile queue --profile sandbox up -d --build
  ```

### Servicios y URLs

| Servicio | URL / Puerto | Descripción |
|---|---|---|
| Frontend Vue 3 | `http://localhost:5174` | Interfaz de chat, Moodle y Centro de Agentes/Workspace |
| Backend API (Nginx + PHP-FPM) | `http://localhost:8001/api` | API REST + streaming SSE concurrente |
| Documentación OpenAPI (Scramble) | `http://localhost:8001/docs/api` | Solo con `APP_ENV=local` |
| PostgreSQL 16 (Laravel) | `localhost:15432` | `monorepo_db` / `monorepo_user` / `secret` |
| LiteLLM Admin UI & API | `http://127.0.0.1:4000/ui` | Panel de administración y Virtual Keys (stack `ollama-litellm`) |
| Redis / Sandbox / Ollama / SearXNG / LiteLLM DB | *Sin puerto público* | Redes internas privadas |

---

## 6. Paso 4 — Inicialización funcional (Modelos, Virtual Keys, Agentes y Moodle)

1. **Aplicar migraciones pendientes** (necesario si actualizas desde una versión anterior, p. ej. para la columna `mnt_mensaje.fuentes_web`):
   ```bash
   docker compose exec backend php artisan migrate
   ```
2. **Verificar conectividad interna Backend → LiteLLM y SearXNG** (usando los clientes reales de Laravel, que sí cargan `apps/backend/.env`):
   ```bash
   docker compose exec backend php artisan tinker --execute="dump(app(\App\Integrations\ProxyIa\ProxyIaContrato::class)->listarModelos());"
   docker compose exec backend php artisan tinker --execute="dump(app(\App\Integrations\BusquedaWeb\BusquedaWebContrato::class)->buscar('ultima version de laravel', 3));"
   ```
   *(Nota: `php -r "getenv('AI_PROXY_API_KEY')"` sin arrancar Laravel devuelve vacío porque esa variable vive en `apps/backend/.env`, no en el entorno OS del contenedor.)*
3. **Sincronizar modelos desde LiteLLM hacia PostgreSQL:**
   ```bash
   docker compose exec backend php artisan modelos:sincronizar --activar
   ```
4. **Asignar Virtual Key personal a cada docente** (autenticado como `ADMIN`; en local el seeder crea `admin@demo.com` / `password`):
   ```bash
   curl -X PUT http://localhost:8001/api/usuarios/<ID_DOCENTE>/litellm-virtual-key \
     -H "Authorization: Bearer <TOKEN_ADMIN>" \
     -H "Content-Type: application/json" \
     -d '{"virtual_key": "<VIRTUAL_KEY_DEL_DOCENTE>"}'
   ```
   Una vez aprovisionados los docentes, cambia `AI_PROXY_REQUIRE_USER_VIRTUAL_KEY=true` en `apps/backend/.env` y reinicia `backend` y `queue`.
5. **Probar búsqueda en internet en Chat y Agentes:**
   - En el chat (`http://localhost:5174`), activa el botón **"Buscar en internet"** debajo de la caja de mensaje para consultar fuentes actualizadas y mostrarlas al pie de la respuesta.
   - En **Configuración → Agentes**, puedes asignar la herramienta `web_search` (Tipo A — lectura) a cualquier agente para que busque en internet de forma autónoma durante sus ejecuciones.
6. **(Opcional) Analizar e importar agentes OpenClaw:**
   ```bash
   docker compose exec backend php artisan agents:analyze-openclaw /ruta/paquete
   docker compose exec backend php artisan agents:import-openclaw /ruta/paquete
   ```
7. **Conectar Moodle por docente:** entra a `http://localhost:5174`, haz clic en **Conectar Moodle** para registrar el token cifrado del docente y usa **Agentes y Workspace** para aprobaciones, evaluaciones IA, ejecuciones, archivos/memoria y auditoría.

---

## 7. Operación diaria y troubleshooting

```bash
# Ver estado de ambos stacks
docker compose -f ../ollama-litellm/docker-compose.yml ps
docker compose -f docker-compose.yml -f docker-compose.gateway.yml --profile redis --profile queue --profile sandbox ps

# Ver logs en vivo
docker compose -f ../ollama-litellm/docker-compose.yml logs -f litellm ollama searxng litellm_db
docker compose logs -f backend queue sandbox

# Detener cada stack de forma independiente (conservando datos y modelos)
docker compose -f docker-compose.yml -f docker-compose.gateway.yml --profile redis --profile queue --profile sandbox down
cd ../ollama-litellm && docker compose down
```

| Síntoma | Causa probable | Solución |
|---|---|---|
| `network ia_gateway_net declared as external, but could not be found` | Se arrancó `chat-innovacion` con `docker-compose.gateway.yml` antes de levantar `ollama-litellm/`. | Levanta primero `cd ollama-litellm && docker compose up -d`. |
| `modelos:sincronizar` falla con `401/403` o lista vacía | `AI_PROXY_API_KEY` vacío o Virtual Key sin acceso a los modelos configurados. | Verifica `models` de la Virtual Key en `http://127.0.0.1:4000/ui`, actualiza `apps/backend/.env` y reinicia `backend`. |
| `503 OLLAMA_CONCURRENCIA_MAXIMA` | Se alcanzó `AI_OLLAMA_MAX_CONCURRENCY` inferencias simultáneas. | Protección intencional de CPU/RAM; reintenta al terminar la inferencia o ajusta el límite. |
| Herramientas Tipo C fallan con conexión rechazada o `401` | Perfil `sandbox` apagado o `SANDBOX_TOKEN` distinto entre `backend` y `sandbox`. | Levanta con `--profile sandbox` y asegura el mismo `SANDBOX_TOKEN` en ambos. |
| `getaddrinfo for redis failed` | `CACHE_STORE=redis` o `QUEUE_CONNECTION=redis` sin `--profile redis`. | Incluye `--profile redis` al arrancar Compose. |
| El chat avisa que no pudo consultar internet o `searxng` no responde | El contenedor `ia_searxng` no está levantado, falta `SEARXNG_SECRET` o el host no tiene salida a internet. | Ejecuta `cd ollama-litellm && docker compose up -d searxng`, revisa `docker compose logs searxng` y verifica `WEB_SEARCH_ENABLED=true` en `apps/backend/.env`. |
| Error `422 BUSQUEDA_WEB_DESHABILITADA` al pulsar **"Buscar en internet"** | `WEB_SEARCH_ENABLED=false` en el entorno del backend. | Cambia `WEB_SEARCH_ENABLED=true` en `apps/backend/.env` (o `docker-compose.gateway.yml`) y reinicia `backend`. |
