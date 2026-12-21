# Reutilización

Antes de crear cualquier archivo nuevo debes verificar si ya existe uno equivalente.

## Componentes

Buscar primero en

shared/components

Si existe uno reutilizable, utilizarlo.

No crear componentes duplicados.

---

## Tipos

Buscar primero

shared/types

Después

modules/<feature>/types

No crear tipos con las mismas propiedades.

---

## Composables

Buscar primero si ya existe un composable equivalente.

No crear

useUsersList

si ya existe

useUsers

que cumple la misma responsabilidad.

---

## Utilidades

Buscar primero en

shared/utils

No duplicar funciones.

---

## Constantes

Buscar primero en

shared/constants (si aplica al proyecto)

No crear constantes repetidas.

---

## API

Antes de crear un endpoint nuevo verificar si ya existe una función equivalente.

---

## Stores

Para verificar permisos del usuario autenticado, utilizar el getter `authStore.hasPermission(permiso)` de `@/stores/auth`. No recorrer manualmente los datos de `authStore.userInfo` en vistas ni componentes.

---

## Backend

Antes de escribir una fórmula, una validación o una consulta, buscar primero en

- los Services del módulo (`app/Services/{Modulo}/`)
- `app/Traits/`
- el Service de otro módulo, si el dato es suyo (se pide a ese Service, no se consulta su tabla)

No duplicar cálculos: si un Service ya calcula algo, el resto del módulo lo llama. Dos copias de la misma fórmula terminan dando resultados distintos.

---

## Regla

Siempre preferir reutilizar antes que crear.
