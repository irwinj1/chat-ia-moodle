# TypeScript Conventions

## Objetivo

Todo el código debe aprovechar TypeScript para mejorar la mantenibilidad y reducir errores.

El tipado debe ser consistente en todo el proyecto.

---

# Tipado

Siempre utilizar el tipo más específico posible.

Evitar:

- any
- unknown cuando pueda utilizarse un tipo concreto

Incorrecto

```ts
const user: any
```

Correcto

```ts
const user: User
```

---

# Inferencia

Permitir que TypeScript infiera tipos cuando sean evidentes.

Incorrecto

```ts
const name: string = "Ana"
```

Correcto

```ts
const name = "Ana"
```

---

# Interfaces duplicadas

Antes de crear una nueva interfaz debes verificar si ya existe una equivalente.

No crear:

UserDTO

UserModel

UserResponse

si todas contienen exactamente las mismas propiedades.

Reutilizar la existente.

---

# Reutilización

Si varias entidades comparten estructura, extraer un tipo compartido.

Ejemplo

Pagination

ApiResponse

SelectOption

---

# Nullable

Representar explícitamente los valores opcionales.

Preferir

string | null

en lugar de any.

---

# Enums

Preferir union types.

Correcto

```ts
type Status =
    | "ACTIVE"
    | "INACTIVE";
```

Evitar enums salvo requerimiento.

---

# Exportaciones

Exportar únicamente los tipos necesarios.

No utilizar export * indiscriminadamente.

---

# Imports

Separar

imports

↓

type imports

utilizando

import type

cuando corresponda.

---

# Responsabilidad

Los tipos pertenecen al módulo que los utiliza.

Mover a shared únicamente cuando sean reutilizados por múltiples módulos.

Nunca copiar tipos entre módulos.
