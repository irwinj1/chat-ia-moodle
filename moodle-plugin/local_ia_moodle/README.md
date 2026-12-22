# Plugin Moodle: `local_ia_moodle` (Asistente IA Institucional)

Plugin local para **Moodle 4.1+ / 5.x** que habilita la creación y edición completa de contenido dentro de los cursos desde los agentes de IA de la plataforma (siempre respetando los permisos/capacidades del docente autenticado en Moodle).

## Qué agrega en Moodle
1. **Servicio externo preconfigurado:** `Asistente IA Institucional` (`asistente_ia_institucional`) que agrupa automáticamente:
   - Funciones nativas de Moodle: cursos (listar, crear, editar), categorías, contenidos, secciones/formato (`core_courseformat_update_course`), tareas, entregas, calificaciones y foros.
   - 5 funciones Web Service adicionales del plugin:
     - `local_ia_update_section` — cambiar nombre y resumen HTML de un tema/sección (crea la sección si aún no existe).
     - `local_ia_add_label` — agregar una etiqueta o bloque HTML dentro de un tema.
     - `local_ia_add_page` — crear una página didáctica (`mod_page`) dentro de un tema.
     - `local_ia_add_url` — agregar un recurso enlace (`mod_url`) dentro de un tema.
     - `local_ia_create_assignment` — crear una tarea evaluable (`mod_assign`) con instrucciones, puntaje y fecha de entrega.

## Instalación en Moodle (en 2 minutos)
1. Comprime la carpeta `local_ia_moodle` como `local_ia_moodle.zip` (o usa `moodle-plugin/local_ia_moodle.zip` ya empaquetado).
2. Inicia sesión como **Administrador** en tu Moodle (por ejemplo en `https://sandbox.moodledemo.net/` con `admin` / `sandbox24` o en tu Moodle institucional).
3. Ve a **Administración del sitio → Extensiones → Instalar extensiones** (*Site administration → Plugins → Install plugins*), sube `local_ia_moodle.zip` y completa la actualización de base de datos.
4. Ve a **Administración del sitio → Servidor → Servicios web → Administrar tokens** (*Manage tokens*) → **Crear token**:
   - Selecciona tu usuario docente/admin.
   - En **Servicio**, elige **Asistente IA Institucional**.
   - Copia el token de 32 caracteres y pégalo en **Conectar Moodle** dentro del chat.

## Seguridad
- Todas las funciones validan el contexto del curso (`validate_context`) y las capacidades reales del usuario en Moodle (`moodle/course:update`, `moodle/course:manageactivities`, `mod/label:addinstance`, `mod/page:addinstance`, `mod/url:addinstance`, `mod/assign:addinstance`).
- En el chat, **todas** las herramientas de escritura son **Tipo B** y requieren aprobación explícita del docente antes de enviarse a Moodle.
