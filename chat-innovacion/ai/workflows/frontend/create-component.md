# Create Component Workflow

## Objetivo

Generar un componente Vue siguiendo la arquitectura y convenciones del proyecto.

---

## Entradas

El usuario debe proporcionar:

- Módulo.
- Nombre del componente.
- Responsabilidad del componente.

---

## Proceso

1. Seleccionar: agents/frontend/component-generator.md

2. Instruir al agente para que:
- Analice el tipado y los requerimientos ANTES de generar código.
- Diseñe mentalmente la estructura, Props y Emits.
- Verifique que todo cumple con el Pattern correspondiente.

3. Generar el componente de forma definitiva, correcto y bien tipado desde el primer intento.

4. Entregar el resultado.

---

## Resultado esperado

Se genera únicamente el componente solicitado.

No deben generarse:

- APIs.
- Composables.
- Queries.
- Mutations.
- Stores.
- Routers.
- Layouts.