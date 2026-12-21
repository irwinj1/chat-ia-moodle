# Plan técnico: Motor propio de agentes educativos e integración con Moodle

**Versión:** 1.0\
**Fecha:** 13 de diciembre de 2026\
**Estado:** Diseño técnico y plan de implementación\
**Objetivo:** Sustituir progresivamente OpenClaw como runtime por una
plataforma institucional propia de agentes educativos, conservando y
migrando todos los agentes, instrucciones, archivos, herramientas y
automatizaciones que sean necesarios.

------------------------------------------------------------------------

## 1. Resumen ejecutivo

Se desarrollará una plataforma educativa multiusuario con:

-   **Frontend:** Vue 3 + TypeScript + Vite.
-   **Backend:** Laravel como API, motor de agentes y capa de seguridad.
-   **Persistencia:** PostgreSQL.
-   **Colas y caché:** Redis.
-   **Modelos de IA:** Bifrost como gateway compatible con OpenAI y Ollama
    como proveedor de inferencia local. Los modelos se solicitan con el
    identificador `ollama/<nombre>`; proveedores externos requieren
    autorización institucional.
-   **Integración académica:** Moodle externo mediante Web Services.
-   **Ejecución de código y comandos:** sandbox aislado, separado del
    proceso principal de Laravel.
-   **Archivos:** almacenamiento privado con control de acceso.
-   **Identidad:** autenticación institucional y autorización por
    usuario, organización, workspace, agente y curso.

La plataforma permitirá que los docentes conversen con agentes
especializados y soliciten operaciones académicas mediante lenguaje
natural: crear cursos, secciones, tareas, cuestionarios y recursos;
consultar entregas; evaluar trabajos; y preparar calificaciones para
aprobación docente.

OpenClaw se conservará durante el inventario, la migración y las pruebas
de equivalencia. No se retirará hasta validar que las funcionalidades
necesarias estén migradas y que el aislamiento y la operación sean
correctos.

## 2. Decisiones confirmadas

  -----------------------------------------------------------------------
  Área                                Decisión
  ----------------------------------- -----------------------------------
  Aislamiento                         Estricto entre docentes y
                                      workspaces

  Acceso                              Exclusivamente mediante portal
                                      propio

  Runtime objetivo                    Motor propio Laravel; OpenClaw deja
                                      de ser runtime al finalizar la
                                      migración

  Construcción actual de agentes      Combinación de instrucciones,
                                      modelos, herramientas, archivos,
                                      comandos y automatizaciones

  Recursos                            Herramientas, archivos y ejecución
                                      de comandos

  Alcance de migración                Todos los agentes y sus
                                      instrucciones

  Moodle                              Servidor externo

  Autenticación Moodle                Token individual por docente

  Publicación de calificaciones       Requiere aprobación del docente

  Alcance de creación Moodle          Global dentro de las
                                      categorías/cursos y capacidades
                                      permitidas a la cuenta individual
                                      en Moodle

  Infraestructura de referencia       4 vCPU, 16 GB RAM, SSD de 500 GB o
                                      más, sin GPU

  Usuarios                            Más de 100 docentes

  Concurrencia objetivo               Más de 20 conexiones/usuarios
                                      concurrentes

  Inferencia local                    Ollama; la concurrencia real de
                                      generación se determinará con
                                      pruebas
  -----------------------------------------------------------------------

**Interpretación de alcance global:** la plataforma no restringirá
artificialmente al docente a una lista local de cursos asignados. Sin
embargo, Laravel nunca podrá ni deberá elevar los permisos que Moodle
concede al token individual. "Global" no significa administrador global
de Moodle.

## 3. Objetivos y alcance funcional

### 3.1. Portal docente

-   Inicio de sesión institucional.
-   Catálogo de agentes disponibles.
-   Chat con streaming de respuestas.
-   Historial de conversaciones.
-   Adjuntar y consultar archivos autorizados.
-   Consultar consumo individual.
-   Administrar conexión individual a Moodle.
-   Revisar y aprobar operaciones pendientes.
-   Revisar propuestas de evaluación.
-   Consultar resultados y errores de las operaciones.

### 3.2. Administración institucional

-   Administrar usuarios, roles y permisos.
-   Crear, importar, versionar y publicar agentes.
-   Asignar agentes a docentes, departamentos o grupos.
-   Administrar herramientas permitidas por agente.
-   Configurar modelos y límites de consumo.
-   Consultar auditoría y métricas.
-   Administrar instancias Moodle autorizadas.
-   Consultar trabajos fallidos y reintentar operaciones seguras.

### 3.3. Capacidades de los agentes

Los agentes podrán, según sus permisos:

-   Consultar cursos, categorías, secciones, actividades y entregas.
-   Crear y actualizar cursos.
-   Crear, modificar, ordenar, ocultar o mostrar secciones.
-   Crear tareas, cuestionarios, recursos y otros módulos admitidos.
-   Preparar estructuras de cursos a partir de instrucciones.
-   Consultar entregas y calificaciones.
-   Evaluar entregas con rúbricas.
-   Proponer notas y retroalimentación.
-   Publicar calificaciones únicamente después de la aprobación docente.
-   Ejecutar herramientas internas y tareas aisladas autorizadas.
-   Utilizar archivos e instrucciones de su versión activa.

Las operaciones de eliminación, publicación de calificaciones y otras
acciones sensibles tendrán controles reforzados.

------------------------------------------------------------------------

## 4. Arquitectura técnica

### 4.1. Diagrama lógico

``` text
Docente / Administrador
        |
        v
Portal Vue 3 + TypeScript
        |
        | HTTPS / API
        v
Laravel - Backend institucional
        |
        +-- Identidad, autenticación y autorización
        +-- Catálogo y versiones de agentes
        +-- Motor de ejecución de agentes
        +-- Constructor de prompts y contexto
        +-- Dispatcher de herramientas
        +-- Aprobaciones
        +-- Integración Moodle
        +-- Archivos y memoria
        +-- Consumo y auditoría
        |
        +-------------------+-------------------+
        |                   |                   |
        v                   v                   v
   PostgreSQL             Redis              Bifrost
        |                   |                   |
        |                   +-- Colas           +-- Ollama
        |                   +-- Caché           +-- Proveedores
        |                   +-- Locks                externos
        |
        +-------------------------------------------+
                                                    |
                                                    v
                                            Moodle externo

Laravel
   |
   +--> Sandbox aislado para scripts y comandos autorizados
   |
   +--> Almacenamiento privado de archivos
```

### 4.2. Componentes

  -----------------------------------------------------------------------
  Componente              Tecnología              Responsabilidad
  ----------------------- ----------------------- -----------------------
  Portal                  Vue 3, TypeScript, Vite Chat, catálogo,
                                                  administración y
                                                  aprobaciones

  API y motor             Laravel                 Autorización,
                                                  orquestación,
                                                  herramientas y reglas

  Base de datos           PostgreSQL 16           Datos institucionales y
                                                  persistencia

  Colas                   Redis + Laravel Queue   Ejecuciones largas y
                                                  trabajos asíncronos

  Gateway IA              Bifrost                 Enrutamiento, claves
                                                  virtuales y medición

  Modelo local            Ollama                  Inferencia local

  Archivos                Almacenamiento privado  Documentos, entregas y
                                                  artefactos

  Ejecución               Sandbox separado        Scripts y comandos
                                                  autorizados

  LMS                     Moodle Web Services     Operaciones académicas
  -----------------------------------------------------------------------

Se recomienda un **monolito modular Laravel**, no microservicios para
cada módulo. Los workers y el sandbox sí deben ejecutarse como procesos
o servicios separados.

### 4.3. Redes y despliegue

-   Mantener el almacenamiento/configuración propia de Bifrost separado de
    los datos institucionales de la aplicación; no compartir la base
    PostgreSQL de Laravel.
-   Utilizar redes privadas para la comunicación entre Laravel, Bifrost y
    Ollama. Desde Bifrost, el endpoint Ollama debe usar el nombre de servicio
    interno (por ejemplo, `http://ollama:11434`), no `localhost`.
-   No publicar PostgreSQL, Redis, Ollama ni Bifrost directamente a
    Internet.
-   Exponer únicamente el portal/API mediante HTTPS y el proxy inverso.
-   Si Bifrost/Ollama se ejecutan en otro Compose, conectar ambos proyectos
    mediante una red Docker externa compartida, con reglas explícitas.
-   Mantener secretos en variables protegidas o gestor de secretos,
    nunca en el repositorio.
-   Fijar versiones de imágenes y modelos en producción; evitar `latest`
    sin control de cambios.

------------------------------------------------------------------------

## 5. Motor propio de agentes

### 5.1. Ciclo de ejecución

1.  Laravel autentica al usuario.
2.  Verifica que el usuario puede utilizar el agente solicitado.
3.  Recupera la versión publicada del agente.
4.  Comprueba workspace, conversación y recursos autorizados.
5.  Construye el contexto con instrucciones, historial y archivos
    permitidos.
6.  Resuelve el modelo y la identidad de consumo del usuario.
7.  Envía la solicitud a Bifrost.
8.  Si el modelo solicita una herramienta, Laravel valida su nombre,
    argumentos, permisos y alcance.
9.  Ejecuta el servicio autorizado o crea un trabajo en el sandbox.
10. Devuelve el resultado al modelo cuando sea necesario.
11. Guarda mensajes, ejecución, herramientas utilizadas, consumo y
    auditoría.
12. Devuelve la respuesta al portal mediante streaming o consulta de
    estado.

El modelo no tendrá acceso directo a la base de datos, secretos, tokens
Moodle ni al sistema de archivos del host.

### 5.2. Servicios principales

  Servicio                  Responsabilidad
  ------------------------- ---------------------------------------
  `AgentRegistry`           Registrar y recuperar agentes
  `AgentResolver`           Verificar disponibilidad y asignación
  `AgentExecutor`           Orquestar ejecuciones
  `PromptBuilder`           Construir instrucciones y contexto
  `ModelRouter`             Resolver proveedor y modelo
  `BifrostClient`           Consumir Bifrost
  `ToolDispatcher`          Ejecutar herramientas permitidas
  `ToolPermissionService`   Validar permisos
  `ContextManager`          Administrar historial y contexto
  `AgentMemoryService`      Gestionar memoria aislada
  `FileContextService`      Recuperar documentos autorizados
  `UsageTracker`            Medir tokens, coste y límites
  `AuditLogger`             Registrar operaciones

### 5.3. Definición interna de un agente

Se creará un formato institucional versionado. Ejemplo conceptual:

``` json
{
  "slug": "tutor-programacion",
  "name": "Tutor de programación",
  "description": "Asistente para aprendizaje de programación",
  "category": "educativo",
  "model": {
    "gateway": "bifrost",
    "model": "ollama/<modelo-aprobado>"
  },
  "instructions": {
    "system_prompt": "Instrucciones del agente...",
    "files": [
      "guia-programacion.md",
      "metodologia-docente.md"
    ]
  },
  "tools": [
    "search_knowledge",
    "moodle_get_courses",
    "moodle_get_course_contents"
  ],
  "execution": {
    "max_iterations": 8,
    "max_tool_calls": 12,
    "timeout": 120
  },
  "permissions": {
    "moodle": [
      "courses.read",
      "activities.read"
    ],
    "files": "workspace",
    "commands": "sandbox"
  }
}
```

El formato es propio; no se debe asumir que coincide literalmente con
`openclaw.json`.

### 5.4. Versiones

Cada cambio de instrucciones, modelo, archivos o herramientas debe crear
una versión nueva. Las ejecuciones deben guardar el identificador de la
versión usada, de forma que sea posible reproducir y auditar el
comportamiento.

------------------------------------------------------------------------

## 6. Migración desde OpenClaw

### 6.1. Fuentes a inventariar

-   `openclaw.json`.
-   `agent-guidance/`.
-   `projects/`.
-   Workspaces de cada agente.
-   Archivos `AGENTS.md`, guías y plantillas.
-   Configuraciones de modelos.
-   Herramientas y plugins.
-   Scripts y comandos.
-   Automatizaciones y tareas programadas.
-   Memoria y sesiones, cuando su formato y utilidad permitan migrarlas.
-   Parches o modificaciones locales de OpenClaw que afecten
    funcionalidades.

No se deben compartir ni importar archivos `.env`, tokens, claves API,
claves privadas ni credenciales. Se trabajará con copias saneadas.

### 6.2. Matriz de migración

  ------------------------------------------------------------------------------
  Elemento OpenClaw       Destino                    Tratamiento
  ----------------------- -------------------------- ---------------------------
  ID y nombre de agente   `agents`                   Importación

  Descripción             `agents`                   Importación

  System prompt           `agent_versions`           Importación y revisión

  Modelo                  Configuración de versión   Adaptación

  Archivos Markdown       Almacenamiento privado     Copia y checksum

  Workspace               Workspace institucional    Transformación

  Herramientas nativas    Registro `tools`           Adaptación/reconstrucción

  Plugins                 Integraciones Laravel      Revisión individual

  Comandos                Sandbox                    Reconstrucción segura

  Automatizaciones        Jobs/Schedules/workflows   Reconstrucción

  Memoria                 `agent_memories`           Migración selectiva

  Sesiones                Conversaciones             Solo si es viable y útil

  Configuraciones y       Documentación técnica      Evaluar equivalencia
  parches                                            
  ------------------------------------------------------------------------------

### 6.3. Clasificación de herramientas

**Tipo A --- Consulta:** buscar documentos, listar cursos, recuperar
actividades. Adaptar a servicios Laravel con validación y permisos.

**Tipo B --- Escritura:** crear actividades, modificar recursos,
actualizar datos. Requiere autorización y, según riesgo, aprobación
explícita.

**Tipo C --- Comandos:** scripts y terminal. Ejecutar exclusivamente en
sandbox con límites y sin secretos del backend.

**Tipo D --- Automatizaciones:** tareas recurrentes y procesos de varias
etapas. Reconstruir con Laravel Jobs, Scheduler o un workflow
controlado.

No se ejecutará código arbitrario proporcionado por el modelo en el
proceso PHP ni en el contenedor principal.

### 6.4. Importador

Construir un comando de importación, por ejemplo:

``` bash
php artisan agents:import-openclaw \
  --config=/ruta/openclaw.json \
  --guidance=/ruta/agent-guidance \
  --projects=/ruta/projects \
  --dry-run
```

El comando deberá:

1.  Leer y validar la configuración.
2.  Detectar todos los agentes.
3.  Resolver workspaces.
4.  Localizar instrucciones y archivos.
5.  Inventariar modelos.
6.  Detectar herramientas, plugins y comandos.
7.  Detectar automatizaciones.
8.  Identificar dependencias y rutas.
9.  Generar un informe de compatibilidad.
10. Exportar agentes al formato institucional.
11. Registrar elementos que requieren reconstrucción.
12. Permitir importar en modo de prueba antes de publicar.

El importador debe ser idempotente: repetirlo no debe duplicar agentes
ni archivos. Debe conservar el ID externo de OpenClaw para trazabilidad.

### 6.5. Informe de compatibilidad

Cada agente debe quedar clasificado como:

-   Migrable con adaptación menor.
-   Requiere reconstrucción de herramientas.
-   Requiere sandbox.
-   Requiere reconstrucción de automatizaciones.
-   Requiere migración o rediseño de memoria.
-   Bloqueado por dependencia o recurso no disponible.

------------------------------------------------------------------------

## 7. Integración Moodle

### 7.1. Decisiones confirmadas

-   Autenticación individual por docente.
-   Cada conexión utiliza el token propio del docente.
-   Las calificaciones propuestas por IA requieren aprobación del
    docente antes de publicarse.
-   El alcance de creación es global dentro de las capacidades que la
    cuenta Moodle individual tenga en la instancia.
-   Moodle es un servidor externo.
-   Laravel actúa como intermediario seguro; el modelo nunca recibe
    tokens ni construye llamadas arbitrarias a Moodle.

### 7.2. Conexión individual

Flujo:

1.  El docente abre la configuración Moodle del portal.
2.  Registra su token individual mediante un canal HTTPS protegido.
3.  Laravel valida el token contra la instancia Moodle permitida.
4.  Recupera la identidad Moodle asociada.
5.  Comprueba servicios y capacidades disponibles.
6.  Guarda la credencial cifrada.
7.  Permite revocar o actualizar la conexión.
8.  Cada operación recupera la conexión del usuario autenticado.

El `moodle_user_id` debe derivarse de la respuesta de Moodle, nunca de
un dato libre enviado por el navegador.

La URL de Moodle debe pertenecer a una lista de instancias autorizadas
para evitar SSRF. Se deben validar HTTPS, hostname y redirecciones.

### 7.3. Almacenamiento de conexión

Tabla propuesta `moodle_connections`:

``` text
id
organization_id
user_id
moodle_instance_id
moodle_user_id
moodle_username
token_encrypted
status
last_validated_at
created_at
updated_at
```

El token debe cifrarse con Laravel Encryption o un gestor de secretos.
No debe aparecer en prompts, logs, respuestas API ni trazas de errores.
Debe existir revocación y política de rotación.

### 7.4. Herramientas Moodle

  Herramienta                    Función
  ------------------------------ --------------------------------------
  `moodle_get_courses`           Consultar cursos
  `moodle_get_categories`        Consultar categorías
  `moodle_create_course`         Crear curso
  `moodle_update_course`         Actualizar curso
  `moodle_get_course_contents`   Consultar contenido
  `moodle_create_section`        Crear sección
  `moodle_update_section`        Modificar sección
  `moodle_move_section`          Reordenar sección
  `moodle_create_assignment`     Crear tarea
  `moodle_update_assignment`     Modificar tarea
  `moodle_create_quiz`           Crear cuestionario
  `moodle_add_resource`          Agregar recurso
  `moodle_get_submissions`       Consultar entregas
  `moodle_get_gradebook`         Consultar calificaciones
  `moodle_grade_submission`      Publicar calificación aprobada
  `moodle_enrol_user`            Inscribir usuario, si está permitido

Las herramientas definitivas dependen de la versión de Moodle, los
plugins instalados, las funciones externas habilitadas y las capacidades
de la cuenta. Se debe verificar el catálogo real de funciones antes de
implementar cada herramienta.

### 7.5. Alcance global y permisos

"Global" significa que el motor puede solicitar operaciones en cualquier
categoría o curso de la instancia, pero cada operación debe comprobar:

-   Que el docente tiene conexión válida.
-   Que la categoría o curso existe.
-   Que el token tiene la capacidad necesaria en ese contexto.
-   Que la función externa está habilitada.
-   Que el agente tiene asignada la herramienta.
-   Que la operación cumple las políticas institucionales.

Laravel no debe confiar en permisos declarados por el modelo ni conceder
permisos adicionales a Moodle.

### 7.6. Planificador de operaciones Moodle

Las instrucciones complejas se transforman en un plan con pasos y
dependencias.

Ejemplo:

> Crea un curso de Programación Web 2027, agrega cuatro secciones y crea
> una tarea en cada sección.

Plan:

1.  Validar categoría y permisos.
2.  Crear curso.
3.  Obtener el ID del curso creado.
4.  Crear sección 1.
5.  Crear sección 2.
6.  Crear sección 3.
7.  Crear sección 4.
8.  Crear las tareas asociadas a cada sección.
9.  Consultar el curso y verificar el resultado.
10. Informar operaciones completadas y fallidas.

Cada paso debe tener estado, entrada validada, resultado, intento y
referencia de Moodle. Deben existir controles de idempotencia para
evitar duplicados al reintentar.

### 7.7. Calificación con aprobación

Flujo obligatorio:

1.  Obtener entrega, instrucciones y rúbrica.
2.  Analizar la entrega.
3.  Generar nota propuesta y retroalimentación.
4.  Guardar evaluación pendiente.
5.  Mostrar al docente los criterios y evidencias.
6.  Permitir aprobar, rechazar o modificar.
7.  Si se modifica la propuesta, invalidar la aprobación anterior.
8.  Antes de publicar, volver a validar identidad, permisos, estado de
    la entrega y versión aprobada.
9.  Publicar en Moodle.
10. Guardar respuesta, fecha, nota final y usuario aprobador.

Estados sugeridos:

-   `pending`
-   `approved`
-   `rejected`
-   `modified`
-   `publishing`
-   `published`
-   `failed`

La IA no publica notas directamente. La aprobación se vincula a una
versión concreta de la evaluación.

### 7.8. Herramientas de Moodle y aprobación

  -----------------------------------------------------------------------
  Operación                           Política
  ----------------------------------- -----------------------------------
  Consultar cursos y contenidos       Permisos Moodle

  Crear cursos                        Capacidad de creación de la cuenta

  Crear secciones                     Permisos del curso

  Crear tareas/cuestionarios          Permisos del curso

  Consultar entregas                  Permisos del curso

  Proponer notas                      Permitido según agente y rúbrica

  Publicar notas                      Aprobación docente obligatoria

  Eliminar cursos/actividades         Confirmación reforzada y permisos
                                      Moodle
  -----------------------------------------------------------------------

Se recomienda comenzar con lectura y creación controlada; después
habilitar otras escrituras tras pruebas.

------------------------------------------------------------------------

## 8. Evaluación académica con IA

### 8.1. Flujo de evaluación

El motor de evaluación debe:

-   Obtener las instrucciones de la actividad.
-   Recuperar la rúbrica vigente.
-   Consultar la entrega autorizada.
-   Analizar el trabajo con criterios explícitos.
-   Generar puntuaciones por criterio.
-   Justificar la evaluación con evidencias.
-   Preparar retroalimentación.
-   Detectar casos ambiguos o que requieren revisión humana.
-   Enviar la propuesta al docente.
-   Publicar únicamente después de la aprobación.

La evaluación debe registrar modelo, versión del agente, versión de la
rúbrica, archivos evaluados, criterios, puntuaciones, observaciones y
aprobación.

La IA no debe inventar evidencia ni atribuir contenido que no aparezca
en la entrega. En evaluaciones de alto impacto, la revisión humana es
obligatoria.

### 8.2. Tablas adicionales

-   `grading_rubrics`
-   `grading_criteria`
-   `grading_evaluations`
-   `grading_evaluation_items`
-   `grading_approvals`
-   `grading_publications`

------------------------------------------------------------------------

## 9. Modelo de datos institucional

### 9.1. Identidad y aislamiento

-   `organizations`
-   `users`
-   `roles`
-   `permissions`
-   `user_roles`
-   `workspaces`
-   `workspace_members`

### 9.2. Agentes

-   `agents`
-   `agent_versions`
-   `agent_tools`
-   `tools`
-   `agent_assignments`
-   `agent_files`
-   `agent_memories`

### 9.3. Conversaciones y ejecuciones

-   `conversations`
-   `messages`
-   `agent_runs`
-   `tool_executions`
-   `execution_approvals`
-   `execution_artifacts`

### 9.4. IA y consumo

-   `ai_providers`
-   `ai_models`
-   `user_ai_credentials`
-   `usage_records`
-   `usage_summaries`

### 9.5. Moodle

-   `moodle_instances`
-   `moodle_connections`
-   `moodle_capabilities` (si se usa como caché informativa, no como
    fuente definitiva de autorización)
-   `moodle_courses` o mapeos locales, cuando sea necesario
-   `moodle_operations`
-   `moodle_operation_steps`

### 9.6. Evaluación y auditoría

-   `grading_rubrics`
-   `grading_criteria`
-   `grading_evaluations`
-   `grading_approvals`
-   `grading_publications`
-   `audit_events`
-   `provisioning_jobs` o `integration_jobs`

### 9.7. Reglas de diseño

-   Incluir `organization_id`, `workspace_id` y `user_id` donde
    corresponda.
-   Aplicar claves foráneas e índices compuestos.
-   Usar Policies y scopes de Laravel.
-   Comprobar autorización en cada lectura y escritura.
-   Considerar PostgreSQL RLS como defensa adicional después de diseñar
    el contexto de identidad por conexión/transacción.
-   No confiar en IDs enviados por Vue.
-   No mezclar datos de Bifrost con los datos institucionales.
-   Cifrar credenciales y excluirlas de auditoría en texto claro.

------------------------------------------------------------------------

## 10. Herramientas, comandos y sandbox

### 10.1. Tipos de herramientas

**Consulta:** servicios Laravel de lectura con validación de permisos.

**Escritura:** servicios Laravel con validación, autorización y
aprobación cuando corresponda.

**Comandos:** tareas ejecutadas en un sandbox independiente.

**Automatizaciones:** Laravel Jobs, Scheduler o workflows controlados.

### 10.2. Requisitos del sandbox

-   Contenedor o entorno efímero separado.
-   Usuario sin privilegios.
-   Límites de CPU, memoria, procesos y tiempo.
-   Sistema de archivos temporal y limitado.
-   Sin acceso a Docker socket.
-   Sin acceso a secretos ni volúmenes privados.
-   Red deshabilitada por defecto; habilitar solo destinos expresamente
    autorizados.
-   Imágenes base controladas y actualizadas.
-   Registro de entrada, salida, duración y código de retorno.
-   Eliminación del entorno al terminar.
-   Límites de tamaño para artefactos.
-   Validación de archivos antes de devolverlos al portal.

El sandbox no debe montar el workspace de otro docente ni el directorio
de datos de Laravel.

------------------------------------------------------------------------

## 11. Bifrost, Ollama y control de consumo

### 11.1. Flujo

``` text
Docente
  |
  v
Vue
  |
  v
Laravel
  |-- Identifica al usuario autenticado
  |-- Resuelve el agente y modelo permitido
  |-- Obtiene la identidad de consumo individual
  v
Bifrost
  |-- Ollama / modelo local
  |-- Proveedores externos autorizados
```

### 11.2. Configuración Bifrost → Ollama

Bifrost es la única puerta del backend hacia los modelos. Ollama queda en
una red privada y solo es alcanzable desde Bifrost. Para el Compose de
Bifrost, la configuración de proveedor sigue el esquema oficial.[1]

```json
{
  "$schema": "https://www.getbifrost.ai/schema",
  "encryption_key": "env.BIFROST_ENCRYPTION_KEY",
  "providers": {
    "ollama": {
      "keys": [
        {
          "name": "ollama-local",
          "value": "",
          "models": ["*"],
          "weight": 1.0,
          "ollama_key_config": {
            "url": "env.OLLAMA_URL"
          }
        }
      ]
    }
  }
}
```

En la red privada, `OLLAMA_URL` debe apuntar al servicio Ollama, por ejemplo
`http://ollama:11434` (no `localhost` desde el contenedor Bifrost). Laravel
solo consume la API compatible con OpenAI de Bifrost (`/v1/models` y
`/v1/chat/completions`). Los identificadores de modelos se conservan con el
prefijo `ollama/` que expone Bifrost.[1] Se selecciona y fija el modelo exacto
tras medir calidad, RAM y latencia en el servidor sin GPU.

### 11.3. Reglas de acceso y consumo

-   Crear una Virtual Key de Bifrost por docente o una identidad equivalente
    con presupuesto, límite y lista de modelos autorizados.
-   Laravel envía la Virtual Key en `x-bf-vk`; nunca se envía al navegador.[2]
-   La credencial de Management API de Bifrost, si se usa para provisionar
    claves, es distinta de una Virtual Key y solo vive en backend/admin.
-   Aplicar listas de modelos permitidos en la Virtual Key; el proveedor Ollama
    de Bifrost puede ver todos los modelos cargados, pero cada docente solo los
    autorizados.
-   Registrar tokens de entrada/salida, modelo, duración, usuario y agente.
-   Verificar capacidades de la versión fijada de Bifrost antes de automatizar
    la creación de claves, presupuestos y consulta de consumo.
-   No asumir que un `user_id` enviado por Vue representa la identidad real.

La configuración actual de la aplicación usa `AI_PROXY_BASE_URL` y
`AI_PROXY_API_KEY`; este último debe ser una Virtual Key de Bifrost. En este
momento es una credencial de gateway compartida por la aplicación; asignar una
Virtual Key distinta por docente sigue siendo un trabajo pendiente de la fase
de cuotas/identidad.

### 11.4. Capacidad del servidor

Infraestructura disponible:

-   4 vCPU.
-   16 GB RAM.
-   SSD de 500 GB o más.
-   Sin GPU.
-   Más de 100 docentes.
-   Más de 20 conexiones concurrentes.

La aplicación puede gestionar múltiples conexiones y trabajos, pero la
inferencia CPU puede ser el cuello de botella. La configuración actual
de Ollama con `OLLAMA_NUM_PARALLEL=1` es un punto de partida
conservador.

Se debe:

-   Usar colas para generaciones.
-   Medir latencia y memoria.
-   Limitar generaciones simultáneas.
-   Usar streaming.
-   Definir límites de tokens y tiempo.
-   Permitir cancelación.
-   Establecer prioridades.
-   Evaluar proveedor externo autorizado o un host separado para
    inferencia si la carga lo exige.

No se debe prometer 20 generaciones simultáneas con buena latencia hasta
medirlo.

------------------------------------------------------------------------

## 12. Estructura de código Laravel

``` text
app/
├── Modules/
│   ├── Identity/
│   │   ├── Models/
│   │   ├── Services/
│   │   └── Policies/
│   ├── Agents/
│   │   ├── Models/
│   │   ├── DTOs/
│   │   ├── Services/
│   │   │   ├── AgentRegistry.php
│   │   │   ├── AgentResolver.php
│   │   │   ├── AgentExecutor.php
│   │   │   └── AgentImporter.php
│   │   └── Actions/
│   ├── AI/
│   │   ├── Clients/
│   │   │   └── BifrostClient.php
│   │   └── Services/
│   │       ├── ModelRouter.php
│   │       ├── PromptBuilder.php
│   │       └── ContextManager.php
│   ├── Tools/
│   │   ├── Contracts/
│   │   ├── Registry/
│   │   ├── Dispatcher/
│   │   └── Implementations/
│   ├── Conversations/
│   ├── Memory/
│   ├── Files/
│   ├── Moodle/
│   │   ├── Clients/
│   │   ├── Services/
│   │   ├── Tools/
│   │   ├── DTOs/
│   │   ├── Policies/
│   │   └── Jobs/
│   ├── Grading/
│   │   ├── Services/
│   │   ├── Models/
│   │   └── Policies/
│   ├── Usage/
│   ├── Sandbox/
│   ├── Approvals/
│   └── Audit/
├── Jobs/
├── Events/
├── Listeners/
└── Http/
    ├── Controllers/
    ├── Requests/
    └── Resources/
```

------------------------------------------------------------------------

## 13. API inicial

### 13.1. Portal docente

  Método   Endpoint                                Función
  -------- --------------------------------------- -------------------------------
  GET      `/api/v1/agents`                        Listar agentes disponibles
  GET      `/api/v1/agents/{id}`                   Ver detalles
  GET      `/api/v1/conversations`                 Listar conversaciones propias
  POST     `/api/v1/conversations`                 Crear conversación
  GET      `/api/v1/conversations/{id}`            Consultar historial
  POST     `/api/v1/conversations/{id}/messages`   Enviar mensaje
  GET      `/api/v1/agent-runs/{id}`               Consultar estado
  POST     `/api/v1/agent-runs/{id}/cancel`        Cancelar ejecución
  GET      `/api/v1/usage/me`                      Consultar consumo
  GET      `/api/v1/approvals`                     Consultar aprobaciones
  POST     `/api/v1/approvals/{id}/approve`        Aprobar operación
  POST     `/api/v1/approvals/{id}/reject`         Rechazar operación

### 13.2. Conexión Moodle

  Método   Endpoint                                Función
  -------- --------------------------------------- ----------------------------
  POST     `/api/v1/moodle/connections`            Registrar token individual
  GET      `/api/v1/moodle/connections/me`         Consultar estado
  POST     `/api/v1/moodle/connections/validate`   Validar conexión
  DELETE   `/api/v1/moodle/connections/me`         Revocar conexión

Los endpoints nunca deben devolver el token almacenado.

### 13.3. Administración

``` text
/api/v1/admin/agents
/api/v1/admin/agents/import
/api/v1/admin/agents/{id}/versions
/api/v1/admin/agents/{id}/tools
/api/v1/admin/tools
/api/v1/admin/users
/api/v1/admin/usage
/api/v1/admin/audit
/api/v1/admin/moodle/instances
```

Para el chat se recomienda SSE o mecanismo equivalente de streaming. Las
tareas largas deben tener un `agent_run_id` y permitir consultar estado
aunque el navegador se desconecte.

------------------------------------------------------------------------

## 14. Interfaz Vue

### 14.1. Vistas principales

-   Inicio y catálogo de agentes.
-   Chat y conversaciones.
-   Archivos del workspace.
-   Conexión Moodle.
-   Bandeja de aprobaciones.
-   Revisión de evaluaciones.
-   Consumo y límites.
-   Administración de agentes.
-   Administración de herramientas.
-   Auditoría y monitoreo.

### 14.2. Confirmación de operaciones

Para operaciones de escritura complejas, el agente presentará un plan
previo con:

-   Curso/categoría de destino.
-   Actividades y secciones que creará.
-   Parámetros relevantes.
-   Operaciones que se ejecutarán.
-   Permisos comprobados.
-   Riesgos o advertencias.
-   Botón de confirmar o cancelar, cuando la política requiera
    aprobación.

El servidor debe volver a validar permisos al ejecutar. La confirmación
visual no sustituye la autorización backend.

------------------------------------------------------------------------

## 15. Seguridad y aislamiento estricto

Requisitos obligatorios:

1.  Cada docente solo puede acceder a sus conversaciones, archivos,
    memorias y ejecuciones.
2.  Los agentes tienen herramientas y permisos explícitos.
3.  Los archivos institucionales no son modificables por docentes sin
    autorización.
4.  Tokens Moodle y claves IA nunca llegan al frontend ni al modelo.
5.  Los comandos se ejecutan fuera del proceso principal.
6.  Las operaciones de escritura Moodle verifican permisos de la cuenta
    individual.
7.  Las calificaciones requieren aprobación docente.
8.  Los destinos externos pasan por allowlist para evitar SSRF.
9.  Toda operación sensible queda auditada.
10. Los documentos y entregas se consideran contenido no confiable; no
    pueden sustituir las instrucciones del sistema.
11. Los workers deben mantener el contexto de usuario aislado y no
    reutilizar datos entre trabajos.
12. Las respuestas de herramientas se validan antes de incorporarse al
    contexto del modelo.
13. Se establecen límites de tamaño, tiempo, iteraciones y llamadas a
    herramientas.
14. Se evita registrar secretos o datos académicos innecesarios.

### Pruebas de aislamiento

Crear al menos dos cuentas de prueba:

-   Docente A.
-   Docente B.

Comprobar que A no puede leer, modificar ni inferir conversaciones,
archivos, memorias, tokens, evaluaciones o ejecuciones de B, incluso
manipulando IDs en las peticiones.

También se debe probar que un agente no puede invocar herramientas no
asignadas ni usar una conexión Moodle de otro docente.

------------------------------------------------------------------------

## 16. Plan de implementación

Las estimaciones son iniciales y dependen del inventario real de
OpenClaw, de las funciones disponibles en Moodle y de la complejidad de
los scripts.

  Fase   Trabajo                                     Estimación
  ------ ----------------------------------------- ------------
  1      Inventario de OpenClaw                       3--5 días
  2      Formato de agentes y modelo de datos         3--5 días
  3      Motor central, conversaciones y Bifrost     7--12 días
  4      Herramientas y sandbox                      7--12 días
  5      Conexiones individuales Moodle               3--5 días
  6      Cursos, secciones y actividades              5--8 días
  7      Evaluación y aprobaciones                    5--8 días
  8      Archivos, memoria y migración                4--7 días
  9      Seguridad y pruebas de carga                 5--8 días
  10     Producción                                   2--4 días

**Estimación global orientativa:** 35--60 días hábiles con trabajo
parcialmente paralelo. La suma de fases no debe interpretarse como
calendario exacto porque algunas actividades se pueden ejecutar en
paralelo y otras dependen de resultados del inventario.

### Fase 1. Inventario de OpenClaw

-   Analizar configuración.
-   Enumerar agentes y workspaces.
-   Revisar instrucciones y archivos.
-   Inventariar herramientas, plugins y scripts.
-   Identificar automatizaciones y memoria.
-   Registrar modelos y dependencias.
-   Generar matriz de migración.

**Entregable:** inventario completo y reporte de compatibilidad.

### Fase 2. Formato y modelo de datos

-   Definir esquema institucional de agentes.
-   Diseñar tablas y relaciones.
-   Definir versionado.
-   Definir catálogo de herramientas.
-   Definir permisos y niveles de ejecución.

**Entregable:** especificación técnica y migraciones iniciales.

### Fase 3. Motor central

-   Autenticación y autorización.
-   Registro y resolución de agentes.
-   Constructor de contexto.
-   Cliente Bifrost.
-   Ejecutor de agentes.
-   Conversaciones e historial.
-   Streaming y cancelación.

**Entregable:** primer agente funcionando desde Vue.

### Fase 4. Herramientas y sandbox

-   Implementar contrato común de herramientas.
-   Crear registro y dispatcher.
-   Adaptar herramientas de consulta.
-   Incorporar aprobaciones para escrituras sensibles.
-   Implementar sandbox.
-   Reconstruir automatizaciones prioritarias.

**Entregable:** herramientas controladas y ejecución aislada.

### Fase 5. Conexiones individuales Moodle

-   Identificar versión Moodle.
-   Verificar REST Web Services.
-   Registrar y validar tokens individuales.
-   Cifrar credenciales.
-   Obtener identidad Moodle.
-   Implementar revocación.
-   Verificar capacidades por contexto.

**Entregable:** conexión individual segura y probada.

### Fase 6. Gestión académica Moodle

-   Consultar cursos y categorías.
-   Crear y actualizar cursos.
-   Crear y modificar secciones.
-   Crear tareas y cuestionarios.
-   Agregar recursos.
-   Implementar planificador de operaciones.
-   Verificar resultados y evitar duplicados.

**Entregable:** agentes capaces de administrar cursos y actividades
autorizadas.

### Fase 7. Evaluación y aprobaciones

-   Recuperar entregas.
-   Integrar rúbricas.
-   Generar propuestas de evaluación.
-   Crear bandeja de aprobación.
-   Permitir aprobar, modificar y rechazar.
-   Publicar calificaciones aprobadas.
-   Auditar la publicación.

**Entregable:** flujo de calificación con aprobación docente.

### Fase 8. Archivos, memoria y migración

-   Migrar instrucciones.
-   Migrar archivos.
-   Crear workspaces privados.
-   Migrar o reconstruir memorias viables.
-   Importar agentes y versiones.
-   Validar equivalencia funcional.

**Entregable:** catálogo completo de agentes migrados o con plan
documentado de reconstrucción.

### Fase 9. Seguridad y pruebas

-   Pruebas de aislamiento.
-   Pruebas de autorización.
-   Pruebas de tokens Moodle.
-   Pruebas de herramientas y sandbox.
-   Pruebas de idempotencia y reintentos.
-   Pruebas de carga con más de 20 conexiones.
-   Medición de CPU, RAM, latencia y consumo.
-   Pruebas de recuperación ante fallos.

**Entregable:** informe de aceptación técnica.

### Fase 10. Producción

-   Desplegar portal y API.
-   Configurar TLS y redes.
-   Importar agentes aprobados.
-   Activar métricas y alertas.
-   Habilitar docentes por grupos.
-   Mantener OpenClaw aislado como referencia de recuperación durante el
    periodo de validación.
-   Retirar OpenClaw solo después de la aceptación formal.

**Entregable:** plataforma institucional operativa.

------------------------------------------------------------------------

## 17. Pruebas de aceptación

La plataforma no se considerará lista hasta superar, como mínimo, estas
pruebas:

### Agentes y migración

-   Todos los agentes de OpenClaw aparecen en el inventario.
-   Cada agente tiene instrucciones y archivos identificados.
-   Las herramientas no migradas están documentadas.
-   Las versiones se pueden recuperar.
-   La ejecución usa la versión esperada.

### Moodle

-   Un docente puede registrar y revocar su token.
-   El token se valida y se asocia a la identidad Moodle correcta.
-   El agente solo opera con la conexión del docente autenticado.
-   Se pueden consultar cursos y categorías permitidos.
-   Se pueden crear cursos, secciones y tareas cuando Moodle lo
    autoriza.
-   Los permisos insuficientes generan errores claros.
-   Las operaciones complejas no se duplican al reintentarse.
-   Las notas no se publican sin aprobación.
-   Una propuesta modificada requiere nueva aprobación.
-   La auditoría registra quién aprobó y qué se publicó.

### Seguridad

-   Docente A no accede a datos de B.
-   Un agente no invoca herramientas no asignadas.
-   El modelo no recibe tokens ni secretos.
-   Los comandos no acceden al host ni a otros workspaces.
-   Los destinos externos están restringidos.
-   Los logs no contienen credenciales.

### Rendimiento

-   Más de 20 conexiones concurrentes en el portal.
-   Medición separada de concurrencia de chat e inferencia.
-   Colas estables y con límites.
-   Cancelación de ejecuciones.
-   Recuperación de trabajos interrumpidos.
-   Consumo de RAM y CPU dentro de límites acordados.

------------------------------------------------------------------------

## 18. Riesgos y mitigaciones

  -----------------------------------------------------------------------
  Riesgo                              Mitigación
  ----------------------------------- -----------------------------------
  Herramientas OpenClaw sin           Inventario y reconstrucción por
  equivalente                         prioridad

  Cambios de API Moodle               Adaptadores y pruebas por versión

  Token Moodle vencido o revocado     Validación, estado y reconexión

  Permisos Moodle insuficientes       Comprobar capacidades antes de
                                      ejecutar

  Publicación incorrecta de notas     Aprobación docente y auditoría

  Duplicación de cursos/actividades   Idempotencia y registro de
                                      operaciones

  Inyección de instrucciones desde    Tratar contenido externo como datos
  documentos                          no confiables

  Ejecución peligrosa de comandos     Sandbox aislado y límites estrictos

  Fuga entre docentes                 Policies, scopes, claves foráneas y
                                      pruebas de aislamiento

  Saturación de Ollama en CPU         Colas, límites y pruebas de carga

  Dependencia de proveedor IA         ModelRouter y proveedores
                                      alternativos autorizados

  Migración incompleta de memoria     Migración selectiva y documentación
                                      de pérdidas
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 19. Información necesaria para iniciar la implementación

### Archivos de OpenClaw

Se necesita una copia saneada de:

-   `openclaw.json`.
-   `agent-guidance/`.
-   `projects/`.
-   Workspaces y archivos de agentes.
-   Configuraciones adicionales de plugins y automatizaciones.
-   Definiciones de herramientas y scripts.

No compartir `.env`, tokens, claves API, credenciales, claves privadas
ni archivos con secretos.

### Información de Moodle

Se necesita confirmar:

-   Versión exacta de Moodle.
-   URL de la instancia, compartida de forma segura en el entorno de
    configuración y no en prompts.
-   REST Web Services habilitado.
-   Funciones externas habilitadas.
-   Plugins relevantes.
-   Permisos de prueba para un docente.
-   Capacidad de crear cursos y administrar categorías.
-   Capacidad de crear secciones, tareas y cuestionarios.
-   Funciones disponibles para consultar entregas y publicar
    calificaciones.

No es necesario compartir tokens reales para realizar el diagnóstico
inicial.

### Información de infraestructura

-   Versiones actuales de Laravel, PHP, Vue y Node.
-   Compose actual de Bifrost/Ollama.
-   Configuración saneada de Bifrost.
-   Configuración del proxy inverso.
-   Modelo Ollama exacto y tamaño.
-   Sistema operativo y recursos disponibles.
-   Política institucional sobre proveedores externos de IA.

------------------------------------------------------------------------

## 20. Primer entregable recomendado

El primer desarrollo debe ser el **analizador e importador de
OpenClaw**, no la reescritura manual de todos los agentes.

Debe producir un informe que indique:

-   Cantidad de agentes.
-   Nombre e ID de cada agente.
-   Instrucciones y archivos asociados.
-   Modelo configurado.
-   Herramientas utilizadas.
-   Plugins y dependencias.
-   Comandos y scripts.
-   Automatizaciones.
-   Memoria y sesiones identificadas.
-   Compatibilidad de migración.
-   Trabajo de reconstrucción necesario.

Con ese informe se define el alcance real del motor y se evita perder
funcionalidades al retirar OpenClaw.

------------------------------------------------------------------------

## 21. Resultado esperado

Al finalizar, la institución dispondrá de una plataforma propia donde:

1.  Los docentes acceden desde un portal Vue.
2.  Cada docente utiliza agentes autorizados y aislados.
3.  Los agentes aprovechan instrucciones y recursos migrados desde
    OpenClaw.
4.  Laravel controla las herramientas y las operaciones.
5.  Bifrost administra el acceso a modelos y el consumo.
6.  Los agentes consultan y administran Moodle con el token individual
    del docente.
7.  Pueden crear cursos, secciones, tareas, cuestionarios y recursos
    dentro de los permisos Moodle.
8.  Pueden evaluar entregas y proponer calificaciones.
9.  El docente aprueba las calificaciones antes de su publicación.
10. Los comandos se ejecutan en un sandbox separado.
11. Todas las operaciones importantes quedan auditadas.
12. La plataforma mantiene aislamiento estricto entre docentes.

**Criterio final de salida:** OpenClaw solo se retira cuando todos los
agentes y funcionalidades necesarias estén inventariados, migrados o
reconstruidos, las pruebas de aislamiento hayan pasado y la integración
Moodle haya superado las pruebas de aceptación.

## Sources

[1] https://docs.getbifrost.ai/providers/supported-providers/ollama — Bifrost Ollama provider documentation
[2] https://docs.getbifrost.ai/features/governance/virtual-keys — Bifrost Virtual Keys documentation

