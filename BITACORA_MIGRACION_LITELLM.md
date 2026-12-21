# Bitácora de Migración Bifrost → LiteLLM e Incidencias Resueltas

Fecha: 2026-12-17  
Alcance: `ollama-litellm/` y `chat-innovacion/` (stack completo Ollama + LiteLLM Proxy + Laravel + Vue 3).

---

## 1. Resumen de la migración de Bifrost a LiteLLM

### Lo que ya se encontraba migrado en código y contenedores
- **Stack independiente `ollama-litellm/`**:
  - `ollama` (`ia_ollama`), `litellm_db` (`ia_litellm_db` en red interna `ia_litellm_db_internal`) y `litellm` (`ia_litellm` expuesto solo en loopback `127.0.0.1:4000`, creando la red compartida `ia_gateway_net`).
  - `config/litellm/config.yaml` exponiendo modelos con prefijo `ollama/<modelo>` hacia `ollama_chat/<modelo>` en `http://ollama:11434`.
- **Conector `chat-innovacion/docker-compose.gateway.yml`**:
  - Apunta `AI_PROXY_BASE_URL` de `backend` y `queue` a `http://litellm:4000/v1` en `ia_gateway_net`.
- **Backend Laravel (`chat-innovacion/apps/backend/`)**:
  - `ProxyIaCliente`: autentica con `Authorization: Bearer <key>` (`Http::withToken(...)`) y lee `x-litellm-call-id` con respaldo en `x-request-id`.
  - `LiteLlmVirtualKeyService`, `ConfigurarLiteLlmVirtualKeyController`, `ConfigurarLiteLlmVirtualKeyRequest` y ruta `PUT /api/usuarios/{usuario}/litellm-virtual-key`.
  - Columnas y modelos migrados: `mnt_usuario.litellm_virtual_key` (cast `encrypted`, oculto en serialización) y `mnt_moodle_evaluacion.litellm_request_id`.
  - Servicios actualizados: `ChatService`, `EjecutorAgenteService`, `MoodleGradeEvaluationService`, `UsuarioService`.
  - Pruebas actualizadas (`ProxyIaClienteTest`, `AsignarVirtualKeyLiteLlmTest`, `ChatGeneralTest`, `ConversacionTest`, `MoodleGradeEvaluationTest`).
- **Frontend (`chat-innovacion/apps/frontend/`)**: sin acoplamiento a Bifrost ni exposición de claves virtuales.

### Lo que se completó durante la revisión
1. **Documentación migrada de Bifrost → LiteLLM**:
   - `MANUAL_DESPLIEGUE_STACK.md`: reescrito completamente para `ollama-litellm/`, `litellm_db`, `127.0.0.1:4000/ui`, `Authorization: Bearer` y `PUT /api/usuarios/{id}/litellm-virtual-key`.
   - `chat-innovacion/ai/proyecto/backend.md`: actualizada la tabla de endpoints y la sección de integración del proxy de IA.
   - `chat-innovacion/ai/proyecto/glosario.md`: actualizado `id_peticion_proxy` a `x-litellm-call-id` / `x-request-id`.
   - `chat-innovacion/docs/aceptacion-tecnica.md`: actualizado criterio #4 a LiteLLM / `LiteLlmVirtualKeyService`.
2. **Normalización de finales de línea (`CRLF` → `LF`)**:
   - Normalizados a `LF` los 12 archivos nuevos de PHP, Docker Compose, YAML y documentación de LiteLLM para evitar problemas en Linux/Docker y cumplir `.gitattributes`.

---

## 2. Incidencias encontradas en despliegue y cómo se solucionaron

### Incidencia 1 — `ollama pull` fallaba por DNS (`lookup registry.ollama.ai on 127.0.0.11:53: server misbehaving`)
- **Causa:** En `ollama-litellm/docker-compose.yml`, la red `ia_ollama_internal` tenía `internal: true`, lo que bloquea el ruteo y el DNS externo del contenedor `ia_ollama` e impide descargar modelos desde `registry.ollama.ai`.
- **Solución:** Se retiró `internal: true` de `ia_ollama_internal` en `ollama-litellm/docker-compose.yml`. Ollama sigue sin publicar ningún puerto al host ni conectarse a `ia_gateway_net` (solo es accesible por `litellm`). En entornos air-gapped de producción se puede reactivar `internal: true` una vez descargados los modelos.
- **Acción en host:** `docker compose down && docker compose up -d` en `ollama-litellm/` para recrear la red.

### Incidencia 2 — `ollama pull qwen3.8` devolvía `412: requires a newer version of Ollama`
- **Causa:** `OLLAMA_IMAGE` estaba fijada en `ollama/ollama:0.6.5`, demasiado antigua para `qwen3.8`.
- **Solución:**
  - Actualizado `OLLAMA_IMAGE=ollama/ollama:0.40.23` en `ollama-litellm/.env` y `ollama-litellm/.env.example`.
  - Registrado `ollama/qwen3.8` → `ollama_chat/qwen3.8` en `ollama-litellm/config/litellm/config.yaml`.

### Incidencia 3 — `php -r "... getenv('AI_PROXY_API_KEY') ..."` devolvía `401 Unauthorized`
- **Causa:** `AI_PROXY_API_KEY` vive en `chat-innovacion/apps/backend/.env`, no como variable de entorno OS del contenedor. Al ejecutar `php -r` fuera de Laravel, `getenv('AI_PROXY_API_KEY')` devuelve vacío y se enviaba `Authorization: Bearer ` sin token.
- **Solución:** Usar comandos de Laravel (`php artisan modelos:sincronizar --activar` o `php artisan tinker --execute="..."`), que sí cargan `.env`. Se corrigió el paso de verificación en `MANUAL_DESPLIEGUE_STACK.md`.

### Incidencia 4 — Cambio de `DEMO_ADMIN_EMAIL` / `DEMO_ADMIN_PASSWORD` no actualizaba el usuario en BD
- **Causa:** `MntUsuarioSeeder` usa `MntUsuario::firstOrCreate(['email' => config('demo.admin_email')], ...)`, por lo que cambiar `.env` requiere limpiar caché de configuración y volver a ejecutar el seeder (o `migrate:fresh --seed` en desarrollo).
- **Nota de acceso:**
  - `/login` usa código de 6 caracteres por correo (con `MAIL_MAILER=log`, el código queda en `apps/backend/storage/logs/laravel.log`, no se envía por SMTP).
  - `/acceso-admin` permite iniciar sesión con correo y contraseña para cuentas con rol `ADMIN`.

### Incidencia 5 — `CORS error` al abrir el frontend en `http://127.0.0.1:5174`
- **Causa:** El navegador distingue `http://127.0.0.1:5174` de `http://localhost:5174`, y `CORS_ALLOWED_ORIGINS` solo permitía `http://localhost:5174`.
- **Solución:** Se actualizó `CORS_ALLOWED_ORIGINS` a `http://localhost:5174,http://127.0.0.1:5174` en `chat-innovacion/docker-compose.yml` y `chat-innovacion/apps/backend/.env`.

### Incidencia 6 — Bug en frontend: cambiar el modelo en una conversación existente no se enviaba al backend
- **Síntoma:** Al cambiar el selector de modelo de `ollama/llama3.1:8b` a `ollama/qwen3.8` en una conversación ya abierta, el backend seguía llamando a `ollama/llama3.1:8b` (que no estaba descargado en Ollama → `500 model 'llama3.1:8b' not found` → *"El servicio de IA no está disponible"* / *"La respuesta quedó incompleta"*).
- **Causa:** `ChatView.vue` actualizaba `modeloId` localmente pero nunca invocaba `PATCH /api/conversaciones/{id}` antes de enviar el mensaje.
- **Solución:**
  - Creado `chat-innovacion/apps/frontend/src/modules/chat/composables/mutation/useUpdateConversacion.ts`.
  - Actualizado `chat-innovacion/apps/frontend/src/modules/chat/views/ChatView.vue` para persistir el cambio de `modelo_id` mediante `updateConversacion` antes de iniciar el stream si cambió respecto a la conversación guardada.
  - Desactivados vía API (`PATCH /api/modelos/{id}`) los modelos no descargados (`ollama/llama3.1:8b` y `ollama/qwen2.5:7b`), dejando activo únicamente `ollama/qwen3.8`.

### Incidencia 7 — `ollama/qwen3.8` terminaba con `llama-server process has terminated: signal: killed` (OOM)
- **Evidencia:** Observado directamente en LiteLLM `/spend/logs`:
  ```text
  litellm.APIConnectionError: Ollama_chatException - {"error":"llama-server process has terminated: signal: killed"}
  ```
- **Causa:** El contenedor `ia_ollama` se quedó sin memoria RAM (OOM Killer en Docker/WSL2) al cargar `qwen3.8`, agravado por `OLLAMA_NUM_PARALLEL=2` (duplica la memoria reservada para KV cache).
- **Acciones recomendadas (pendiente según recursos del host):**
  1. Reducir `OLLAMA_NUM_PARALLEL=1` en `ollama-litellm/.env` y recrear el servicio `ollama` (`docker compose up -d ollama`).
  2. Si la RAM disponible en WSL2/Docker Desktop es < 8–12 GB, usar un modelo cuantizado más liviano (ej. `qwen2.5:3b` o `llama3.2:3b`, ~2 GB RAM) y registrarlo en `ollama-litellm/config/litellm/config.yaml` o desde la Admin UI (`http://127.0.0.1:4000/ui`), seguido de `php artisan modelos:sincronizar --activar`.
  3. Si se desea ejecutar `qwen3.8`, asignar al menos 8–12 GB de RAM a WSL2 (`%USERPROFILE%\.wslconfig` → `memory=12GB`) o Docker Desktop Resources.

---

## 3. Referencia rápida de variables críticas

### `ollama-litellm/.env`
- `OLLAMA_IMAGE`: versión fijada de Ollama (`ollama/ollama:0.40.23`).
- `OLLAMA_NUM_PARALLEL`: usar `1` en entornos con poca RAM/CPU.
- `LITELLM_MASTER_KEY` (`sk-...`): **solo** para administración y crear Virtual Keys. Nunca ponerla en `chat-innovacion`.
- `LITELLM_SALT_KEY` (`sk-salt-...`): clave de cifrado de BD de LiteLLM (**inmutable** una vez inicializada la BD).
- `LITELLM_DB_PASSWORD` / `LITELLM_UI_PASSWORD`: credenciales para PostgreSQL interno de LiteLLM y Admin UI (`http://127.0.0.1:4000/ui`).

### `chat-innovacion/apps/backend/.env`
- `AI_PROXY_BASE_URL=http://litellm:4000/v1` (también inyectada por `docker-compose.gateway.yml`).
- `AI_PROXY_API_KEY=<VIRTUAL_KEY_DE_CATALOGO>`: Virtual Key (`sk-...`) creada en LiteLLM con acceso a los modelos aprobados (nunca la Master Key).
- `AI_PROXY_REQUIRE_USER_VIRTUAL_KEY`: `false` durante transición; `true` cuando cada docente tenga su clave asignada vía `PUT /api/usuarios/{id}/litellm-virtual-key`.
- `SANDBOX_TOKEN`: secreto aleatorio generado por el operador; debe coincidir entre `chat-innovacion/apps/backend/.env` y el entorno de `docker compose` (`chat-innovacion/.env` o variable de shell) cuando se usa `--profile sandbox`.
- `CORS_ALLOWED_ORIGINS=http://localhost:5174,http://127.0.0.1:5174`.

---

## 4. Comandos útiles de diagnóstico

```bash
# Ver modelos descargados en Ollama
cd ollama-litellm
docker compose exec ollama ollama list

# Ver logs de LiteLLM y Ollama
docker compose logs --tail=80 litellm ollama

# Ver últimos errores registrados por LiteLLM (usando LITELLM_MASTER_KEY)
curl -s http://127.0.0.1:4000/spend/logs?summarize=false \
  -H "Authorization: Bearer <LITELLM_MASTER_KEY>"

# Sincronizar catálogo de modelos desde LiteLLM hacia PostgreSQL de Laravel
cd ../chat-innovacion
docker compose exec backend php artisan modelos:sincronizar --activar

# Ejecutar pruebas automatizadas del backend y análisis estático
docker compose exec backend php artisan test
docker compose exec backend vendor/bin/phpstan analyse
```

---

## 5. Nuevas funcionalidades implementadas en esta sesión (RBAC, Aprobación de Registros, Dashboard y Credenciales Personales)

### 5.1. Sistema multi-rol y permisos granulares (RBAC)
- **Migración:** `chat-innovacion/apps/backend/database/migrations/2026_12_19_000001_create_rbac_and_user_approval_tables.php`
  - Tablas: `ctl_rol`, `ctl_permiso`, `mnt_rol_permiso`, `mnt_usuario_rol`, `mnt_usuario_permiso`.
  - Columnas nuevas en `mnt_usuario`: `estado_registro` (`pendiente` | `aprobado` | `rechazado`), `aprobado_por`, `aprobado_at`, `motivo_rechazo`.
- **Modelos y seeder:** `CtlRol`, `CtlPermiso`, `CtlRolPermisoSeeder` (integrado en `DatabaseSeeder`).
  - Roles base: `ADMIN`, `COORDINADOR_CARRERA` (ve dashboard y usuarios, sin aprobar ni editar), `DOCENTE`, `ESTUDIANTE`, `USUARIO`.
  - Permisos base: `dashboard.ver`, `usuarios.ver`, `usuarios.crear`, `usuarios.editar`, `usuarios.eliminar`, `usuarios.aprobar`, `usuarios.virtual_key`, `roles.gestionar`, `modelos.gestionar`, `agentes.gestionar`, `grupos.gestionar`, `auditoria.ver_todos`, `moodle.usar`.
- **Autorización real en backend:** middleware `TienePermiso` (alias `permiso:...` en `bootstrap/app.php`), aplicado a rutas de `usuarios`, `roles`, `modelos`, `agentes`, `grupos` y `dashboard`.
- **Modelos por rol:** `ModeloIaService` y `AsignarModelosRolRequest` soportan todos los roles del catálogo; cada usuario hereda la unión de los modelos de todos sus roles activos + excepciones individuales.
- **API y UI de roles:** `RolController`, `RolService`, `routes/api/roles/roles.php` y pestaña **Roles y permisos** (`ConfiguracionRolesTab.vue`) en `ConfiguracionView.vue`.

### 5.2. Registro con aprobación, re-solicitud y correo de activación
- **Registro (`AuthService::registrar`, `AuthController::registro`, `RegistroRequest`):**
  - Toda nueva solicitud queda en `estado_registro = 'pendiente'` y `activo = false`, sin enviar código de acceso todavía.
  - Si un correo fue **rechazado**, puede volver a enviar solicitud (regresa a `pendiente` y limpia `motivo_rechazo`).
  - `CodigoAccesoService` y `AuthService::login` impiden el acceso mientras la cuenta no esté aprobada y activa.
- **Aprobación / Rechazo (`UsuarioService`, `UsuarioController`):**
  - `POST /api/usuarios/{usuario}/aprobar` (`permiso:usuarios.aprobar`): asigna roles múltiples, permisos directos opcionales, modelos de IA, grupos de agentes y opcionalmente Virtual Key de LiteLLM; activa la cuenta, registra auditoría y envía `CuentaActivadaMail` (`resources/views/mail/cuenta-activada.blade.php`).
  - `POST /api/usuarios/{usuario}/rechazar` (`permiso:usuarios.aprobar`): marca `rechazado` con motivo opcional y registra auditoría.
- **Frontend:** `RegistroView.vue` (confirmación de solicitud pendiente), `UsersView.vue` (pestañas *Todos / Pendientes / Aprobados / Rechazados* + botones según permisos), `UserApproveDialog.vue`, `UserRejectDialog.vue`, `UserFormDialog.vue` (multi-rol y permisos directos).

### 5.3. Dashboard real en Inicio (`/home`)
- **Backend:** `DashboardService`, `DashboardController`, `GET /api/dashboard/resumen` (`permiso:dashboard.ver`).
- **Frontend:** `HomeView.vue` y `modules/home/api/dashboard.ts` reemplazan la pantalla demo de Vuetify por KPIs reales (solicitudes pendientes, usuarios activos, conversaciones/mensajes, tokens hoy y 7 días, modelos/agentes activos), cola de solicitudes pendientes con aprobación directa, distribución de usuarios por rol, uso por modelo (7 días) y auditoría reciente.

### 5.4. Credenciales personales (LiteLLM + Moodle) por usuario
- **Backend:** `GET /api/perfil/litellm-virtual-key` y `PUT /api/perfil/litellm-virtual-key` (`ConfigurarLiteLlmVirtualKeyController`, `LiteLlmVirtualKeyService` con validación opcional contra `GET /v1/models` en LiteLLM antes de guardar cifrada; nunca expone la clave). Moodle mantiene sus endpoints personales `/api/moodle/connections`.
- **Frontend:** botón **Mis credenciales** en la barra superior (`DashboardLayout.vue`) que abre `MisCredencialesDialog.vue` con pestañas **API Key LiteLLM** y **Moodle** para cualquier usuario autenticado.

### 5.5. Identidad visual y login personalizables (sin marca hardcodeada de Innovación)
- **Backend:**
  - Migración `2026_12_19_000002_create_ctl_configuracion_sistema_table.php` + modelo `CtlConfiguracionSistema`.
  - Permiso `apariencia.gestionar` agregado a `CtlPermiso` y `CtlRolPermisoSeeder`.
  - Endpoints en `routes/api/configuracion/apariencia.php`:
    - `GET /api/sistema/apariencia` (público, declarado en `tests/rutas_publicas.php`).
    - `GET /api/sistema/apariencia/imagen/{tipo}` (`logo` | `login`, público, servido desde `storage/app/private/apariencia` con `X-Content-Type-Options: nosniff`; bloquea SVG para prevenir XSS).
    - `POST /api/sistema/apariencia` (`permiso:apariencia.gestionar`, `multipart/form-data` para textos + subida/eliminación de `logo_principal` y `login_imagen`).
  - Correos `CodigoAccesoMail` y `CuentaActivadaMail` actualizados para usar dinámicamente `nombre_plataforma` y `nombre_institucion`.
- **Frontend:**
  - Retiradas las referencias visibles a `chat-innovacion` y `Secretaría de Innovación` de `index.html`, `DashboardLayout.vue`, `AppSidebar.vue`, `LoginView.vue`, `RegistroView.vue` y `LoginAdminView.vue`.
  - Store `useAparienciaStore` (`stores/apariencia.ts`) cargado al iniciar `App.vue`, actualizando `document.title`, barra superior, sidebar y pantallas de login/registro.
  - Nueva pestaña **Identidad y login** (`ConfiguracionAparienciaTab.vue`) dentro de `ConfiguracionView.vue`, con edición de todos los textos, carga/eliminación de logo principal e imagen de login y vista previa en vivo.

### 5.6. Pruebas agregadas / actualizadas
- Nuevos: `apps/backend/tests/Feature/Usuario/RbacYAprobacionRegistroTest.php`, `apps/backend/tests/Feature/Configuracion/AparienciaSistemaTest.php`.
- Actualizados: `AsignarVirtualKeyLiteLlmTest.php`, `RegistroYRolesTest.php`, `AdministracionModelosTest.php`, `ModelosPorRolTest.php`.

---

## 6. Estado de verificación y comandos pendientes en el host
- **Verificado en vivo / estáticamente:**
  - Conectividad `LiteLLM (/health/liveliness, /health/readiness, /v1/models)` → `200 OK`.
  - Conectividad `Backend (/up, /api/auth/login, /api/modelos, /api/conversaciones)` → `200 OK`.
  - Enrutamiento completo `Backend → LiteLLM → Ollama` confirmado en `/spend/logs` de LiteLLM.
  - Verificación estática PSR-4 y reglas de `ArquitecturaTest` sobre los archivos PHP (0 violaciones, 0 ciclos entre módulos).
- **Pendiente de ejecutar en tu host (con Docker/PHP/pnpm):**
  ```bash
  cd chat-innovacion

  # 1. Aplicar migración RBAC + aprobación y sembrar roles/permisos base
  docker compose exec backend php artisan migrate --force
  docker compose exec backend php artisan db:seed --class=CtlRolPermisoSeeder --force

  # 2. Validar backend (tests + PHPStan)
  docker compose exec backend php artisan test
  docker compose exec backend ./vendor/bin/phpstan analyse --memory-limit=1G

  # 3. Validar frontend
  pnpm --filter @monorepo/frontend type-check
  pnpm --filter @monorepo/frontend lint:check
  ```
  - Ajustar RAM de WSL2/Ollama (`OLLAMA_NUM_PARALLEL=1` o modelo de 3B) y confirmar una generación completa exitosa en el chat.
  - Cerrar sesión y volver a iniciar sesión en el frontend para refrescar `roles` y `permisos` en `authStore`.
  - `plan_tecnico_motor_agentes_educativos_moodle.md` conserva referencias a Bifrost como documento histórico de diseño original.
