# Modify Module (Backend)

## Objetivo

Modificar o extender un módulo que ya existe en el backend: corregir observaciones, agregar endpoints, cambiar una regla de negocio o un estado, sin romper lo que el módulo ya hace.

Para un módulo nuevo se usa `create-module.md`.

---

## Entradas

El usuario debe proporcionar:

- Módulo afectado
- Qué cambia y por qué (observación, requerimiento o error)
- Qué no se debe tocar, si aplica

---

## Proceso

**Antes del paso 1, rama de trabajo:** trabajar en una rama de trabajo según "Ramas" en `AGENTS.md`, nunca directo en la rama base. Antes de pedir la auditoría, los cambios tienen que estar en commits de esa rama: el prompt de auditoría compara `[rama]` contra `[rama-base]` (la rama base definida en `AGENTS.md`) y no ve lo que no esté en un commit.

1. **Leer el módulo completo antes de cambiarlo:** Controllers, Requests, Resources, Services, Models y Enums que usa, rutas de `routes/api/{modulo}/` y sus tests.

2. **Buscar antes de escribir:** si la lógica que se necesita (un cálculo, una validación, una consulta) ya existe en un Service del módulo o en `app/Traits/`, reutilizarla. No copiar fórmulas de otro Service.

3. **Revisar los usos de lo que se modifica:** si el cambio toca un método, una constante, un Enum de estado o un método como `permiteEdicion()`, listar todos sus usos (`grep`) y revisar cada uno. Un método de estado responde una sola pregunta (ver "Estados de una entidad" en `context/architecture/backend.md`).

4. **Aplicar el cambio** siguiendo `context/architecture/backend.md` y el checklist de `ai/agents/backend/module-generator.md` en lo que corresponda. Si el cambio procesa archivos subidos, seguir `context/patterns/archivos.md`.

5. **Tests:** agregar los casos de la política de "Tests" de `context/architecture/backend.md` para cada endpoint o regla nueva o modificada. Un test existente solo se cambia si la regla cambió, y se explica en el MR. Si el cambio es un refactor que no cambia el comportamiento, no se agregan tests: la suite existente tiene que pasar sin modificarla.

6. **Documentar, si aplica:** según "Cuándo se documenta" en `ai/proyecto/README.md`; si el cambio deja desactualizado algo documentado, se corrige. En un proyecto creado desde la plantilla va en `ai/proyecto/backend.md`, los términos en `ai/proyecto/glosario.md` y una regla de la plantilla que se aplica distinto en `ai/proyecto/excepciones.md`; los archivos de `ai/` de la plantilla no se editan. En el repositorio de la plantilla ("Rama base" `template-v1` en `AGENTS.md`) se actualiza `ai/` directamente: la sección que corresponda de `ai/context/architecture/backend.md` ("Módulos implementados", "Traits compartidos", la tabla de estados del módulo) y `ai/context/glossary.md` ("Términos"), además de lo que el cambio deje desactualizado en `apps/*/README.md` o en los checklists de `ai/agents/`.

7. **Validar:**
   - `php artisan test`
   - `bash tests/pgsql.sh`, si el cambio toca SQL crudo, el trait `Search`, migraciones o funciones propias de PostgreSQL (ver "Tests" en `context/architecture/backend.md`)
   - `php artisan scramble:analyze`
   - `./vendor/bin/phpstan analyse --memory-limit=1G`

8. **Auditar:** pasar el cambio por el agente `ai/agents/backend/auditoria-backend.md` antes de abrir el MR y resolver o explicar sus hallazgos. La auditoría la hace **otro agente o una sesión nueva**, no la misma que hizo el cambio: revisar el propio trabajo con el checklist no es una auditoría. Si no puedes iniciar otro agente, termina en el paso 7 y deja indicado que falta la auditoría, con el prompt para pedirla:

   ```text
   Lee ai/agents/backend/auditoria-backend.md y actúa como ese agente. Audita la rama [rama] contra [rama-base]. No modifiques nada; entrega el reporte con el formato del agente.
   ```

---

## Resultado esperado

El módulo con el cambio aplicado, sin lógica duplicada, con tests para lo nuevo y lo modificado, validaciones en verde y el reporte de auditoría resuelto o explicado en el MR.
