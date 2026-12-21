# Query Pattern

## Objetivo

Este documento define el estándar obligatorio para implementar Queries utilizando TanStack Query.

Todas las operaciones de lectura deben seguir exactamente este patrón.

---

## Ubicación

Todas las Queries deben vivir dentro de:

```
modules/<feature>/composables/query
```

Un archivo por query, con export por defecto. Ejemplo de referencia:

```
modules/users/composables/query/useUsers.ts
```

---

## Implementación

Toda Query debe:

- consumir únicamente funciones del directorio `api`
- utilizar `useQuery`
- definir `queryKey`
- definir `queryFn`
- utilizar `placeholderData` cuando aplique
- utilizar `staleTime`
- retornar directamente `useQuery`

Nunca utilizar Axios.

---

## queryKey

Toda Query debe definir una `queryKey` estable.

Cuando la consulta dependa de parámetros reactivos, debe utilizar `computed`.

Correcto

```ts
queryKey: computed(() => [
    "users",
    params.value
])
```

Correcto

```ts
queryKey: ["roles"]
```

Nunca utilizar valores reactivos directamente.

---

## queryFn

La propiedad `queryFn` debe consumir exclusivamente funciones del directorio `api`.

Correcto

```ts
queryFn: () => fetchUsers(params.value.page, params.value.per_page, params.value.search ?? "")
```

Correcto

```ts
queryFn: fetchRoles
```

Incorrecto

```ts
queryFn: () => axios.get(...)
```

---

## Placeholder

Cuando la consulta represente información paginada o requiera mantener el estado anterior, debe utilizar:

```ts
placeholderData: previous => previous
```

No utilizar `placeholderData` cuando no exista un beneficio para la experiencia del usuario.

---

## staleTime

La configuración global está en `core/plugins/vueQueryClient.ts`: `staleTime` de 1 hora, `retry: false` y sin recarga al volver a la ventana.

Los listados que cambian con frecuencia sobrescriben `staleTime` con un valor corto, como el módulo de referencia:

```ts
staleTime: 5000
```

Cambiar este valor únicamente cuando exista una justificación funcional.

---

## Retry

Las Queries deben utilizar la configuración global del proyecto (`retry: false`).

No modificar `retry` individualmente salvo que exista una necesidad específica.

---

## Tipado

El tipo de la Query sale de la función de `api` que consume, que ya está tipada (ver `api.md`):

- Un registro: `IApiDataObjectResponse<T>` de `@/shared/types/IApiResponses`.
- Listados paginados: `{ data: T[]; total: number }`, que devuelve `fetchWithPagination<T>()`.

Los parámetros de un listado usan `QueryParamsWithSearch` de `@/shared/types/QueryParams`.

Nunca utilizar `any`.

---

## Ejemplo

```ts
import { useQuery } from "@tanstack/vue-query";
import { type Ref, computed } from "vue";
import { fetchUsers } from "@/modules/users/api/users";
import type { QueryParamsWithSearch } from "@/shared/types/QueryParams";

const useUsers = (params: Ref<QueryParamsWithSearch>) => {
  return useQuery({
    queryKey: computed(() => ["users", params.value]),
    queryFn: () => fetchUsers(params.value.page, params.value.per_page, params.value.search ?? ""),
    placeholderData: (prev) => prev,
    staleTime: 5000,
  });
};

export default useUsers;
```

---

## Retorno

Toda Query debe retornar directamente:

```ts
useQuery(...)
```

Nunca envolver el resultado.

Nunca transformar datos.

Nunca mapear respuestas.

Nunca ejecutar lógica de negocio.

---

## Responsabilidades prohibidas

Nunca:

- utilizar Axios
- consumir endpoints directamente
- construir URLs
- transformar respuestas HTTP
- implementar lógica de negocio
- modificar stores
- realizar navegación
- mostrar notificaciones
- modificar componentes

---

## Checklist

Antes de finalizar verifica:

- [ ] Consume únicamente funciones del directorio `api`
- [ ] Utiliza `useQuery`
- [ ] Define `queryKey`
- [ ] Define `queryFn`
- [ ] Utiliza `computed` cuando existen parámetros reactivos
- [ ] Utiliza `placeholderData` cuando aplica
- [ ] Utiliza el `staleTime` definido por el proyecto
- [ ] Utiliza el tipado correcto
- [ ] Retorna directamente `useQuery`
- [ ] No utiliza Axios
- [ ] No contiene lógica de negocio