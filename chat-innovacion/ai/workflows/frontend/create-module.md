# Create Module

## Objetivo

Generar un módulo completo siguiendo la arquitectura y los estándares definidos por el proyecto.

Si el módulo ya existe y solo necesita modificarse o extenderse, usar `ai/workflows/frontend/modify-module.md`.

---

## Entradas

El usuario debe proporcionar:

- nombre del módulo
- entidad principal del módulo
- operaciones requeridas (si aplica)
- si el módulo debe registrar rutas
- si el módulo requiere Store

---

## Proceso

**Antes del paso 1, rama de trabajo:** trabajar en una rama de trabajo según "Ramas" en `AGENTS.md`, nunca directo en la rama base. Antes de pedir la auditoría, los cambios tienen que estar en commits de esa rama: el prompt de auditoría compara `[rama]` contra `[rama-base]` (la rama base definida en `AGENTS.md`) y no ve lo que no esté en un commit.

1. Buscar si ya existe un módulo equivalente.

2. Si existe:
- Seguir `ai/workflows/frontend/modify-module.md`.

3. Si no existe, ANTES de delegar a los agentes debes:
- Analizar profundamente los requerimientos, la entidad principal y las operaciones.
- Planificar la arquitectura y los tipos (interfaces) requeridos según context/architecture/frontend.md y context/conventions/typescript.md.

4. Para cada archivo a generar, instruye al agente correspondiente para que analice y aplique el diseño antes de escribir código. Utilizar los agentes en este orden lógico (tipos y API primero, luego Queries/Mutations, y finalmente Componentes):
- Tipos compartidos (si aplica)
- API → api-generator
- Queries → vue-query-generator
- Mutations → vue-query-generator
- Componentes y vistas → component-generator
- Router (`router.ts`) → `component-generator`: generar las rutas asociadas a las vistas del módulo asegurando incluir `name` y `meta: { layout: 'Dashboard' }` en las vistas principales.

5. Asegurarse que cada agente realice la generación final bien tipada y validada desde el primer intento (revisando mentalmente sus checklists sin gastar tokens en refactorizaciones de autocorrección posteriores).

6. **Agregar tests** según la política de `ai/frontend.md` (diálogo de acción nuevo o modificado que ejecute una mutación, o cambio en `core/router` o el guard).

7. **Documentar:** un módulo nuevo siempre se documenta, breve: qué hace, dónde está y las decisiones que no son obvias ("Cuándo se documenta" en `ai/proyecto/README.md`). En un proyecto creado desde la plantilla va en `ai/proyecto/frontend.md`, los términos en `ai/proyecto/glosario.md` y una regla de la plantilla que se aplica distinto en `ai/proyecto/excepciones.md`; los archivos de `ai/` de la plantilla no se editan. En el repositorio de la plantilla ("Rama base" `template-v1` en `AGENTS.md`) se actualiza `ai/` directamente: la sección que corresponda de `ai/context/architecture/frontend.md` (estructura, router, integraciones) y `ai/context/glossary.md` ("Términos"), además de lo que el cambio deje desactualizado en `apps/*/README.md` o en los checklists de `ai/agents/`.

8. **Ejecutar validación:** `pnpm --filter @monorepo/frontend type-check`, `pnpm --filter @monorepo/frontend lint:check` y `pnpm --filter @monorepo/frontend test`. Los tres deben pasar en verde.

9. **Auditar:** pasar el cambio por el agente `ai/agents/frontend/auditoria-frontend.md` antes de abrir el MR y resolver o explicar sus hallazgos. La auditoría la hace **otro agente o una sesión nueva**, no la misma que hizo el cambio: revisar el propio trabajo con el checklist no es una auditoría. Si no puede iniciar otro agente, la IA termina en el paso 8 y deja indicado que falta la auditoría, con este prompt:

   ```text
   Lee ai/agents/frontend/auditoria-frontend.md y actúa como ese agente. Audita la rama [rama] contra [rama-base]. No modifiques nada; entrega el reporte con el formato del agente.
   ```

---

## Resultado esperado

Entregar únicamente el módulo solicitado siguiendo la arquitectura y convenciones del proyecto, con la validación en verde y la auditoría completada (o el prompt para ejecutarla).
