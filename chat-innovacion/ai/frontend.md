# Frontend AI Kit

## Contexto base

Todos los workflows utilizan:

- context/architecture/frontend.md
- context/architecture/integraciones.md (si hay un proveedor externo)
- context/conventions/*
- context/patterns/*
- proyecto/ (lo propio del proyecto, si existe)

---

## Workflows disponibles

### Crear un módulo

→ workflows/frontend/create-module.md

### Modificar un módulo existente

→ workflows/frontend/modify-module.md

### Crear un componente

→ workflows/frontend/create-component.md

### Crear una API

→ workflows/frontend/create-api.md

### Crear una Query

→ workflows/frontend/create-query.md

### Crear una Mutation

→ workflows/frontend/create-mutation.md

---

## Agentes

### Arquitecto

→ agents/frontend/architect.md

### API Generator

→ agents/frontend/api-generator.md

### Vue Query Generator

→ agents/frontend/vue-query-generator.md

### Component Generator

→ agents/frontend/component-generator.md

### Auditoría Frontend

→ agents/frontend/auditoria-frontend.md

---

## Validación

Antes de dar una tarea por terminada:

1. `pnpm --filter @monorepo/frontend type-check` (0 errores).
2. `pnpm --filter @monorepo/frontend lint:check` (0 errores, sin `--fix`).
3. `pnpm --filter @monorepo/frontend test` (todos en verde).

### Tests requeridos

- Toda vista o componente nuevo que abra un `<AppDialog>` o `<AppFormDialog>` para ejecutar una mutación debe incluir al menos un test en `__tests__/` que monte el componente con `registerGlobalComponents` (es asíncrono y debe invocarse con `await`), abra el diálogo, haga clic en el botón de confirmación renderizado y verifique que la mutación fue invocada.
- Un cambio en `core/router` o en el guard incluye un test del guard que cubra al menos: entrar sin sesión, una ruta permitida, una ruta no permitida y la redirección de `/`.

