# Implementación de los 12 Agentes Docentes

Fecha: 2026-12-21  
Alcance: `chat-innovacion/apps/backend/` (seeders idempotentes, versionado, grupos, herramientas reales y pruebas de aceptación).

---

## 1. Mecanismo existente reutilizado

No se crearon tablas, rutas, controladores, herramientas ficticias ni interfaces paralelas. Se reutilizó íntegramente la arquitectura existente:

- **Modelos:** `CtlAgente` (`ctl_agente`), `CtlAgenteVersion` (`ctl_agente_version`) y `CtlGrupo` (`ctl_grupo` / `mnt_grupo_agente`).
- **Versionado inmutable:** `AgenteVersionService::publicarSiguiente()`, publicando la versión `1` para cada agente junto a su ficha estructurada `perfil-agente.json` en `ctl_agente_version.archivos`.
- **Autorización por grupos:** `AgenteService` (`permitidosPara`, `autorizar`, `promptEfectivo`), asignando los 11 agentes de gestión/docencia/evaluación al grupo `docentes` (los `ADMIN` conservan acceso global) y `tutor-academico` a `docentes` y `estudiantes`.
- **Motor y herramientas:** `CatalogoHerramientasService`, `RegistroHerramientasService` y `EjecutorAgenteService` (Tipo A lectura, Tipo B escritura con aprobación obligatoria en `mnt_aprobacion_ejecucion`, Tipo C sandbox aislado en `monorepo_sandbox` y bloqueo Tipo D con auditoría en `mnt_evento_auditoria`).
- **Integración Moodle:** `MoodleConnectionService` (token cifrado individual por docente), `MoodleCourseOperationService` y `MoodleGradeEvaluationService` (borradores pendientes con invalidación automática de aprobación al modificarse).
- **Siembra automática al montar el proyecto:** `docker/entrypoint.sh` ejecuta `php artisan db:seed --no-interaction --force`, que invoca `DatabaseSeeder` → `CtlAgenteDocenteSeeder`.

---

## 2. Agentes creados y preservados

Se preservaron sin modificar ni duplicar los 3 agentes base de `CtlAgenteSeeder` (`Asistente general`, `Asistente de programación`, `Analista de datos`) y se incorporaron los **12 agentes docentes** en `Database\Seeders\CtlAgenteDocenteSeeder`, identificados por `external_id` único (idempotente: re-ejecutar `db:seed` no duplica registros ni sobrescribe ediciones administrativas):

| # | Slug (`external_id`) | Nombre | Categoría | Grupos | Herramientas reales asignadas |
|---|---|---|---|---|---|
| 1 | `coordinador-academico` | Coordinador académico | `coordinacion` | `docentes` | `moodle_get_courses`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |
| 2 | `administrador-cursos-moodle` | Administrador de cursos Moodle | `moodle` | `docentes` | `moodle_get_courses`, `moodle_get_categories`, `moodle_create_course`, `memoria_buscar`, `memoria_guardar` |
| 3 | `disenador-contenidos-moodle` | Diseñador de contenidos y secciones | `moodle` | `docentes` | `moodle_get_courses`, `moodle_get_course_contents`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |
| 4 | `creador-actividades-moodle` | Creador de actividades y evaluaciones | `moodle` | `docentes` | `moodle_get_courses`, `moodle_get_course_contents`, `moodle_get_assignments`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |
| 5 | `planificador-didactico` | Planificador didáctico | `pedagogia` | `docentes` | `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar`, `web_search` |
| 6 | `generador-material-didactico` | Generador de material didáctico | `contenidos` | `docentes` | `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar`, `web_search` |
| 7 | `tutor-academico` | Tutor académico | `tutoria` | `docentes`, `estudiantes` | `moodle_get_courses`, `moodle_get_course_contents`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar` |
| 8 | `evaluador-tareas` | Evaluador de tareas | `evaluacion` | `docentes` | `moodle_get_courses`, `moodle_get_assignments`, `moodle_get_submissions`, `moodle_proponer_evaluacion`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |
| 9 | `evaluador-programacion` | Evaluador de programación | `evaluacion-tecnica` | `docentes` | `moodle_get_courses`, `moodle_get_assignments`, `moodle_get_submissions`, `moodle_proponer_evaluacion`, `sandbox_ejecutar_python`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |
| 10 | `seguimiento-academico` | Seguimiento académico | `seguimiento` | `docentes` | `moodle_get_courses`, `moodle_get_course_contents`, `moodle_get_assignments`, `moodle_get_submissions`, `memoria_buscar`, `memoria_guardar` |
| 11 | `investigador-academico` | Investigador académico | `investigacion` | `docentes` | `web_search`, `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |
| 12 | `gestor-conocimiento-institucional` | Gestor de conocimiento institucional | `conocimiento` | `docentes` | `workspace_list_files`, `workspace_read_file`, `memoria_buscar`, `memoria_guardar` |

---

## 3. Archivos creados o modificados

- **Creado:** `chat-innovacion/apps/backend/database/seeders/CtlAgenteDocenteSeeder.php`
- **Modificado:** `chat-innovacion/apps/backend/database/seeders/DatabaseSeeder.php` (invoca `CtlAgenteDocenteSeeder::class` tras `CtlGrupoSeeder::class`)
- **Creado:** `chat-innovacion/apps/backend/tests/Feature/Agente/AgentesDocentesSeederTest.php`
- **Creado:** `AGENTES_DOCENTES_IMPLEMENTACION.md`

---

## 4. Permisos, seguridad y límites aplicados

- **Validación estricta de herramientas:** El seeder filtra contra `CatalogoHerramientasService::catalogo()`, y `EjecutorAgenteService` bloquea cualquier herramienta prohibida o no autorizada registrando auditoría en `mnt_evento_auditoria`.
- **Límites de ejecución globales:** `AGENT_MAX_ITERATIONS=6`, `AGENT_MAX_TOOL_CALLS=10`, `AGENT_RUN_TIMEOUT=180` (documentados también en `perfil-agente.json` junto a `temperatura` y `max_tokens` por agente).
- **Aprobación humana obligatoria:**
  - `moodle_create_course` (Tipo B) pausa la ejecución en `esperando_aprobacion` hasta aprobación explícita del docente.
  - `moodle_proponer_evaluacion` (Tipo B) genera únicamente borradores pendientes (`status = pending`); editar la evaluación (`MoodleGradeEvaluationService::actualizar`) limpia `approved_by`/`approved_at` y la deja en `modified` exigiendo nueva confirmación antes de publicar.
- **Sandbox exclusivo:** `evaluador-programacion` ejecuta código estudiantil únicamente mediante `sandbox_ejecutar_python` en el contenedor aislado `monorepo_sandbox` (red interna sin salida, `read_only`, sin secretos ni acceso al host).
- **Aislamiento y confidencialidad:** Todas las herramientas operan con el `usuario_id` de la sesión autenticada; nunca se exponen tokens Moodle ni Virtual Keys en prompts, logs ni respuestas.

---

## 5. Dependencias o capacidades pendientes

Se mapearon únicamente herramientas existentes; quedan documentadas las extensiones pendientes para futuras iteraciones:

1. **Delegación multi-agente automática (`coordinador-academico`):** `EjecutorAgenteService` ejecuta un agente por corrida y no cuenta con herramientas nativas de sub-delegación ni cola de subtareas. El coordinador descompone, asigna el slug especialista adecuado y consolida resultados; automatizar la delegación requerirá una herramienta dedicada en `CatalogoHerramientasService`/`EjecutorAgenteService` con límite de profundidad, propagación de `usuario_id` y prevención de ciclos.
2. **Escrituras adicionales en Moodle:** La integración actual soporta lectura de categorías, cursos, contenidos, tareas y entregas, creación de cursos y propuesta/publicación de calificaciones con aprobación, pero aún no implementa `moodle_update_course`, `moodle_create_section`, `moodle_update_section`, `moodle_move_section`, `moodle_create_assignment`, `moodle_update_assignment`, `moodle_create_quiz`, `moodle_add_resource` ni consulta agregada de libro de calificaciones (`moodle_get_grades_report`). Las instrucciones de cada agente lo advierten explícitamente para no simular éxito.
3. **Sandbox multi-lenguaje (`evaluador-programacion`):** El microservicio `docker/sandbox/` ejecuta Python aislado; otros lenguajes se cubren mediante análisis estático hasta incorporar más runtimes en el sandbox.
4. **Conectores académicos e indexación vectorial:** `investigador-academico` usa `web_search` (SearXNG/DuckDuckGo) y workspace privado; `gestor-conocimiento-institucional` opera sobre archivos y memorias privadas del workspace sin motor vectorial dedicado.

---

## 6. Instrucciones para activar y administrar los agentes

1. **Al levantar el proyecto desde cero (automático):** `docker/entrypoint.sh` ejecuta `php artisan db:seed --no-interaction --force`, sembrando automáticamente los grupos (`docentes`, `estudiantes`) y los 12 agentes docentes.
2. **Manualmente en un entorno existente:**
   ```bash
   docker exec monorepo_backend php artisan db:seed --class=CtlAgenteDocenteSeeder --force
   ```
3. **Administración en la interfaz web:**
   - Como `ADMIN`, en **Configuración → Agentes y comportamiento** se pueden consultar, activar/desactivar o publicar nuevas versiones de cada agente.
   - En **Configuración → Grupos y agentes**, asignar a cada docente al grupo **Docentes** (y a estudiantes al grupo **Estudiantes**) habilita los agentes correspondientes en el selector del chat.

---

## 7. Pruebas ejecutadas y resultados

- `php artisan test --filter="AgentesDocentesSeederTest|MotorAgenteTest|MoodleGradeEvaluationTest"` → **13/13 pruebas aprobadas** (catálogo de 12 agentes, idempotencia del seeder, herramientas reales permitidas, control de acceso por grupos docentes/estudiantes, ejecución aislada en sandbox y bloqueo de `shell_exec`, aprobación obligatoria de Moodle/calificaciones, invalidación de aprobación al modificar y no exposición de tokens).
- `php artisan db:seed --force` ejecutado dos veces seguidas en PostgreSQL → creación limpia e idempotente de los 12 agentes docentes (15 registros totales junto a los 3 iniciales).
- `./vendor/bin/phpstan analyse --memory-limit=512M database/seeders/CtlAgenteDocenteSeeder.php database/seeders/DatabaseSeeder.php` → **`[OK] No errors`**.
