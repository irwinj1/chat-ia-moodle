# Backend AI Kit

## Contexto base

Todos los workflows utilizan:

- context/architecture/backend.md
- context/architecture/integraciones.md (si hay un proveedor externo)
- context/patterns/archivos.md (si un endpoint recibe archivos)
- context/conventions/naming.md
- context/glossary.md
- proyecto/ (lo propio del proyecto, si existe)

Módulo de referencia: **usuarios** (`MntUsuario`, `UsuarioService`, `UsuarioController`).

---

## Agentes

### Generador de módulos

→ agents/backend/module-generator.md

### Auditoría Backend (solo lectura, antes del MR)

→ agents/backend/auditoria-backend.md

---

## Workflows disponibles

### Crear un módulo

→ workflows/backend/create-module.md

### Modificar o extender un módulo existente

→ workflows/backend/modify-module.md

### Crear un Job (procesamiento diferido)

→ workflows/backend/create-job.md
