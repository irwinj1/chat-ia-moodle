# Create Module (Backend)

## Objetivo

Generar o modificar un módulo completo en el backend (Laravel) siguiendo la arquitectura en capas y los estándares definidos por el proyecto.

---

## Entradas

El usuario debe proporcionar:

- Nombre de la entidad o módulo (ej. `Producto`, `Categoria`)
- Atributos de la entidad (campos de la base de datos)
- Operaciones requeridas (CRUD completo o específico)
- Validaciones especiales requeridas
- Si requiere relaciones con otras entidades

---

## Proceso

**Antes del paso 1, rama de trabajo:** trabajar en una rama de trabajo según "Ramas" en `AGENTS.md`, nunca directo en la rama base. Antes de pedir la auditoría, los cambios tienen que estar en commits de esa rama: el prompt de auditoría compara `[rama]` contra `[rama-base]` (la rama base definida en `AGENTS.md`) y no ve lo que no esté en un commit.

1. Buscar si la entidad o el módulo ya existe parcialmente.

2. Si existe: seguir `ai/workflows/backend/modify-module.md`.

3. Si no existe:

Generar el nuevo módulo siguiendo exactamente las convenciones de:

- `context/architecture/backend.md`

Para cada componente utilizar las directrices del agente correspondiente:

- Agente Backend → `ai/agents/backend/module-generator.md`

El orden recomendado de creación es:
1. Migración (`database/migrations/`)
2. Modelo (`app/Models/`), con el trait `HasFactory`
3. Factory (`database/factories/{Modelo}Factory.php`)
4. Form Requests (`app/Http/Requests/{Modulo}/`)
5. Resource (`app/Http/Resources/{Modulo}/`)
6. Service (`app/Services/{Modulo}/`)
7. Controller (`app/Http/Controllers/Api/{Modulo}/`)
8. Rutas del módulo (`routes/api/{modulo}/{modulo}.php`); se cargan automáticamente y quedan protegidas por defecto
9. Tests en `tests/Feature/{Modulo}/` según la política de "Tests" de `context/architecture/backend.md`, con los datos creados por la factory

4. Validar que la lógica de negocio resida exclusivamente en el Service, que los datos se validen en los Form Requests y que los errores se lancen como excepciones (ver "Manejo de errores" en `context/architecture/backend.md`).

5. Validar que se cumplan las "Reglas entre módulos" de `context/architecture/backend.md` y que `tests/Unit/ArquitecturaTest.php` pase.

6. **Documentar:** un módulo nuevo siempre se documenta, breve: qué hace, dónde está y las decisiones que no son obvias ("Cuándo se documenta" en `ai/proyecto/README.md`). En un proyecto creado desde la plantilla va en `ai/proyecto/backend.md`, los términos en `ai/proyecto/glosario.md` y una regla de la plantilla que se aplica distinto en `ai/proyecto/excepciones.md`; los archivos de `ai/` de la plantilla no se editan. En el repositorio de la plantilla ("Rama base" `template-v1` en `AGENTS.md`) se actualiza `ai/` directamente: la sección que corresponda de `ai/context/architecture/backend.md` ("Módulos implementados", "Traits compartidos", la tabla de estados del módulo) y `ai/context/glossary.md` ("Términos"), además de lo que el cambio deje desactualizado en `apps/*/README.md` o en los checklists de `ai/agents/`.

7. **Validar:**
   - `php artisan test`
   - `bash tests/pgsql.sh`, si el cambio toca SQL crudo, el trait `Search`, migraciones o funciones propias de PostgreSQL (ver "Tests" en `context/architecture/backend.md`)
   - `php artisan scramble:analyze`
   - `./vendor/bin/phpstan analyse --memory-limit=1G`

8. **Auditar:** pasar el cambio por el agente `ai/agents/backend/auditoria-backend.md` antes de abrir el MR y resolver o explicar sus hallazgos. La auditoría la hace **otro agente o una sesión nueva**, no la misma que creó el módulo: revisar el propio trabajo con el checklist no es una auditoría. Si no puedes iniciar otro agente, termina en el paso 7 y deja indicado que falta la auditoría, con el prompt para pedirla:

   ```text
   Lee ai/agents/backend/auditoria-backend.md y actúa como ese agente. Audita la rama [rama] contra [rama-base]. No modifiques nada; entrega el reporte con el formato del agente.
   ```

---

## Resultado esperado

Entregar el módulo solicitado con todas sus capas integradas (Controller -> Service -> Model), sus rutas disponibles, tests para cada endpoint, validaciones en verde y el reporte de auditoría resuelto o explicado en el MR.
