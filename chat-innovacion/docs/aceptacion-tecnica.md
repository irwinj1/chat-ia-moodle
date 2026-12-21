# Matriz de Aceptación Técnica — Motor de Agentes Educativos + Moodle

Verificación de cumplimiento frente a `plan_tecnico_motor_agentes_educativos_moodle.md`:

| # | Criterio de aceptación | Estado | Evidencia verificada |
|---|---|---|---|
| 1 | Infraestructura concurrente (sin `php artisan serve`), worker de cola larga y despliegue endurecido | Cumplido | `docker/backend/Dockerfile` (`php:8.4.28-fpm` + `nginx`, `fastcgi_buffering off`), `docker/backend/php-fpm.conf`, `docker-compose.yml` (`queue:work --tries=1 --timeout=300`), `docker-compose.prod.yml` |
| 2 | Analizador e importador OpenClaw (`--dry-run` por defecto, idempotente, sin secretos ni ejecución) | Cumplido | `OpenClawAnalyzer`, `OpenClawImportService`, comandos `agents:analyze-openclaw` y `agents:import-openclaw`, pruebas unitarias y de comando |
| 3 | Versionado inmutable de agentes y trazabilidad por mensaje/ejecución | Cumplido | `ctl_agente_version`, `AgenteVersionService`, `mnt_mensaje.version_agente_id`, `mnt_ejecucion_agente.version_agente_id` |
| 4 | Enrutamiento vía proxy institucional (LiteLLM) con Virtual Key individual cifrada y control de concurrencia Ollama | Cumplido | `ProxyIaCliente` (`completarConHerramientas` + `generarStream`), `LiteLlmVirtualKeyService`, `Cache::lock` slots en `EjecutorAgenteService` |
| 5 | Motor propio de agentes con herramientas Tipo A/B/C/D, límites de iteraciones y cancelación | Cumplido | `CatalogoHerramientasService`, `RegistroHerramientasService`, `EjecutorAgenteService`, `POST /api/ejecuciones-agente/{id}/cancelar` |
| 6 | Bloqueo estricto de herramientas no autorizadas y prohibidas con registro en auditoría | Cumplido | `MotorAgenteTest::test_bloquea_herramientas_no_autorizadas_y_prohibidas_con_auditoria` |
| 7 | Aprobación humana obligatoria para herramientas Tipo B con reanudación controlada | Cumplido | `mnt_aprobacion_ejecucion`, `POST /api/aprobaciones/{id}/aprobar` y `/rechazar`, `MotorAgenteTest` |
| 8 | Sandbox Tipo C aislado (sin Docker socket, usuario no-root, read-only, sin red, límites de recursos) | Cumplido | `docker/sandbox/Dockerfile`, `docker/sandbox/server.py`, `SandboxHttpCliente`, red `internal: true` en `docker-compose.yml` |
| 9 | Conexiones individuales seguras con Moodle (allowlist anti-SSRF, token cifrado por usuario, sin URL del cliente) | Cumplido | `MoodleCliente`, `MoodleConnectionService`, `MoodleConnectionTest`, `MoodleAssignmentReadTest` |
| 10 | Planificador Moodle idempotente con aprobación/rechazo y lectura de estructura de cursos | Cumplido | `MoodleCourseOperationService`, `GET /api/moodle/courses/{id}/contents`, `MoodleCourseOperationTest`, `MoodleFlujoCompletoTest` |
| 11 | Evaluación académica IA con evidencia literal, anti-prompt-injection, edición docente invalidando aprobación previa y publicación solo tras aprobación explícita | Cumplido | `MoodleGradeEvaluationService`, `PATCH /api/moodle/grade-evaluations/{id}/review`, `MoodleGradeEvaluationTest`, `MoodleFlujoCompletoTest` |
| 12 | Aislamiento estricto Docente A vs Docente B (workspace privado, memoria, ejecuciones, aprobaciones, Moodle, auditoría sin secretos) y UI Vue accesible | Cumplido | `WorkspaceAislamientoTest`, `AuditoriaConsumoTest`, `MotorAgenteTest`, `CentroAgentesDialog.vue`, `motorAgente.spec.ts`, `ArquitecturaTest`, `RutasProtegidasTest`, PHPStan (0 errores), Vitest + `vue-tsc` + `eslint` |
