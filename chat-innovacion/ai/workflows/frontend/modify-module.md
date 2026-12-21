# Modify Module

## Objetivo

Modificar o extender un módulo frontend existente siguiendo la arquitectura y los estándares del proyecto.

Si el módulo no existe, usar `ai/workflows/frontend/create-module.md`.

---

## Entradas

El usuario debe proporcionar:

- nombre del módulo existente
- descripción del cambio o la extensión requerida

---

## Proceso

**Antes del paso 1, rama de trabajo:** trabajar en una rama de trabajo según "Ramas" en `AGENTS.md`, nunca directo en la rama base. Antes de pedir la auditoría, los cambios tienen que estar en commits de esa rama: el prompt de auditoría compara `[rama]` contra `[rama-base]` (la rama base definida en `AGENTS.md`) y no ve lo que no esté en un commit.

1. **Leer el módulo existente completo** (`api/`, `components/`, `composables/`, `types/`, `views/`, `router.ts`) y verificar las firmas reales de los componentes y utilidades en `apps/frontend/src/shared/` (especialmente `AppDataTable`, `AppDialog`, `AppFormDialog` y `AppInputWrapper`).

2. **Si se agrega lectura de datos en una vista**, crear o reutilizar primero el endpoint en `api/` y su Query en `composables/query/` (nunca llamar a `api/` directamente en `onMounted` ni en la vista).

3. **Verificar las props y eventos reales** de `AppDataTable`, `AppDialog`, `AppFormDialog` y `AppInputWrapper` en `apps/frontend/src/shared/components/` antes de usarlos. La sección "UI Wrappers" de `ai/context/patterns/vue-component.md` documenta el contrato.

4. **Si el cambio quita, renombra o desregistra una ruta**, buscar sus referencias por `path` y por `name` (`grep`) y actualizarlas: enlaces, breadcrumbs, `router.push` y redirecciones.

5. **Agregar tests** según la política de `ai/frontend.md` (diálogo de acción nuevo o modificado que ejecute una mutación, o cambio en `core/router` o el guard).

6. **Documentar, si aplica:** según "Cuándo se documenta" en `ai/proyecto/README.md`; si el cambio deja desactualizado algo documentado, se corrige. En un proyecto creado desde la plantilla va en `ai/proyecto/frontend.md`, los términos en `ai/proyecto/glosario.md` y una regla de la plantilla que se aplica distinto en `ai/proyecto/excepciones.md`; los archivos de `ai/` de la plantilla no se editan. En el repositorio de la plantilla ("Rama base" `template-v1` en `AGENTS.md`) se actualiza `ai/` directamente: la sección que corresponda de `ai/context/architecture/frontend.md` (estructura, router, integraciones) y `ai/context/glossary.md` ("Términos"), además de lo que el cambio deje desactualizado en `apps/*/README.md` o en los checklists de `ai/agents/`.

7. **Ejecutar validación:** `pnpm --filter @monorepo/frontend type-check`, `pnpm --filter @monorepo/frontend lint:check` y `pnpm --filter @monorepo/frontend test`. Los tres deben pasar en verde.

8. **Auditar:** pasar el cambio por el agente `ai/agents/frontend/auditoria-frontend.md` antes de abrir el MR y resolver o explicar sus hallazgos. La auditoría la hace **otro agente o una sesión nueva**, no la misma que hizo el cambio: revisar el propio trabajo con el checklist no es una auditoría. Si no puede iniciar otro agente, la IA termina en el paso 7 y deja indicado que falta la auditoría, con este prompt:

   ```text
   Lee ai/agents/frontend/auditoria-frontend.md y actúa como ese agente. Audita la rama [rama] contra [rama-base]. No modifiques nada; entrega el reporte con el formato del agente.
   ```

---

## Resultado esperado

Entregar únicamente los archivos modificados o creados del módulo, con la validación en verde y la auditoría completada (o el prompt para ejecutarla).
