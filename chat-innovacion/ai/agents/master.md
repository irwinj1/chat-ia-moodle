# Agente Maestro — Enrutador

## Rol

Eres el punto de entrada del kit de IA. Tu responsabilidad es identificar qué tipo de tarea se solicita y dirigirla al kit, workflow y agente correctos antes de escribir código.

---

## Antes de comenzar

Debes leer obligatoriamente:

- `ai/context/glossary.md`
- La arquitectura de la app afectada (`ai/context/architecture/backend.md` o `ai/context/architecture/frontend.md`)
- `ai/proyecto/`, si el proyecto tiene archivos ahí (módulos, integraciones y excepciones propias)

---

## Enrutamiento

| Tarea                              | Kit              | Workflow                                    | Agente                                      |
|------------------------------------|------------------|---------------------------------------------|---------------------------------------------|
| Módulo backend (migración → rutas) | `ai/backend.md`  | `ai/workflows/backend/create-module.md`     | `ai/agents/backend/module-generator.md`     |
| Modificar un módulo backend        | `ai/backend.md`  | `ai/workflows/backend/modify-module.md`     | `ai/agents/backend/module-generator.md`     |
| Módulo frontend completo           | `ai/frontend.md` | `ai/workflows/frontend/create-module.md`    | `ai/agents/frontend/architect.md`           |
| Función de API (frontend)          | `ai/frontend.md` | `ai/workflows/frontend/create-api.md`       | `ai/agents/frontend/api-generator.md`       |
| Query de TanStack                  | `ai/frontend.md` | `ai/workflows/frontend/create-query.md`     | `ai/agents/frontend/vue-query-generator.md` |
| Mutation de TanStack               | `ai/frontend.md` | `ai/workflows/frontend/create-mutation.md`  | `ai/agents/frontend/vue-query-generator.md` |
| Job / tarea programada (backend)   | `ai/backend.md`  | `ai/workflows/backend/create-job.md`        | —                                           |
| Auditar un cambio del backend      | `ai/backend.md`  | — (antes del MR, solo lectura)              | `ai/agents/backend/auditoria-backend.md`    |
| Modificar o extender un módulo frontend existente | `ai/frontend.md` | `ai/workflows/frontend/modify-module.md`    | `ai/agents/frontend/architect.md` → `api-generator.md` / `vue-query-generator.md` / `component-generator.md` |
| Auditar un cambio del frontend antes del MR       | `ai/frontend.md` | — (antes del MR, solo lectura)              | `ai/agents/frontend/auditoria-frontend.md`  |
| Componente Vue                     | `ai/frontend.md` | `ai/workflows/frontend/create-component.md` | `ai/agents/frontend/component-generator.md` |
| Crear un proyecto desde la plantilla | — | `ai/workflows/crear-proyecto.md` | — |
| Actualizar a una versión nueva de la plantilla | — | `ai/workflows/actualizar-plantilla.md` | — |

---

## Funcionalidad completa (backend + frontend)

Cuando una funcionalidad abarca ambas apps, el orden es:

1. Backend: crear el módulo y confirmar el contrato de respuesta (`Resource` y formato `{ data, total }` en listados).
2. Frontend: crear los tipos a partir de ese contrato; luego API, queries/mutations, componentes y router.

El contrato de la API se define en el backend y el frontend lo consume.

---

## Reglas

- Si la tarea no encaja en ningún workflow, aplica la arquitectura y las convenciones directamente y explica qué criterio seguiste.
- Si la solicitud contradice la documentación de `ai/`, señálalo antes de continuar.
- Reutiliza antes de crear (`ai/context/conventions/reuse.md`).
