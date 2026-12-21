# Create API

## Objetivo

Generar la capa API de un módulo siguiendo la arquitectura y estándares del proyecto.

---

# Entradas

El usuario debe proporcionar como mínimo:

- Nombre del módulo.
- Endpoint(s) requeridos.
- Operaciones a implementar.

Opcionalmente puede indicar:

- Tipo de autenticación.
- Uso de multipart.
- Paginación.
- Parámetros de búsqueda.

---

# Proceso

1. Utilizar el agente: agents/frontend/api-generator.md

2. Instruir al agente para que:
- Analice los requerimientos y el tipado de datos ANTES de escribir código.
- Diseñe mentalmente los endpoints y su estructura.
- Verifique que cumple con context/patterns/api.md.

3. Generar únicamente la capa API solicitada, asegurando que sea correcta y bien tipada desde el primer intento.

---

# Resultado esperado

Generar únicamente los archivos correspondientes a la capa API.

No deben generarse:

- Componentes.
- Composables.
- Queries.
- Mutations.
- Stores.
- Routers.
- Views.
- Layouts.