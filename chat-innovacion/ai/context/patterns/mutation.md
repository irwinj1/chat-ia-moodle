# Mutation Pattern

## Objetivo

Este documento define el estándar obligatorio para implementar Mutations utilizando TanStack Query.

Todas las operaciones de escritura (Create, Update y Delete) deben seguir exactamente este patrón.

---

## Ubicación

Todas las Mutations deben vivir dentro de:

```
modules/<feature>/composables/mutation
```

Un archivo por mutation, con export por defecto. Ejemplos de referencia:

```
modules/users/composables/mutation/useAddUser.ts

modules/users/composables/mutation/useUpdateUser.ts

modules/users/composables/mutation/useDeleteUser.ts
```

---

## Implementación

Toda Mutation debe:

- consumir únicamente funciones del directorio `api`
- utilizar `useMutation`
- definir `mutationFn`
- implementar `onSuccess`
- implementar `onError`
- invalidar únicamente las queries afectadas
- retornar directamente `useMutation`

Nunca utilizar Axios.

---

## mutationFn

La propiedad `mutationFn` debe consumir exclusivamente funciones del directorio `api`.

Correcto

```ts
mutationFn: (params: FormData) => addUser(params)
```

Correcto

```ts
mutationFn: (payload) => updateUser(id, payload)
```

Incorrecto

```ts
mutationFn: () => axios.post(...)
```

---

## Tipado

Todas las respuestas deben utilizar las interfaces definidas en:

```
@/shared/types/IApiResponses
```

Ejemplos

```
IApiMessagesResponseSuccess

IApiMessagesResponseSuccessWithData<T>
```

Nunca utilizar `any`.

---

## onSuccess

Toda Mutation debe implementar `onSuccess`.

El parámetro `data` debe estar tipado utilizando una interfaz de `IApiResponses`.

Dentro de `onSuccess` siempre debe:

- ejecutar `apiMessagesResponsesSuccess()`
- invalidar las queries correspondientes utilizando `queryClient.invalidateQueries()`

Ejemplo

```ts
onSuccess: async (data: IApiMessagesResponseSuccess) => {
  apiMessagesResponsesSuccess(data.message);
  await queryClient.invalidateQueries({ queryKey: ["users"] });
},
```

Las funciones `apiMessagesResponsesSuccess` y `apiMessagesResponsesErrorWarning` vienen de `@/shared/utils/functions/apiMessagesResponses`.

Nunca:

- navegar
- cerrar diálogos
- limpiar formularios
- modificar componentes

---

## onError

Toda Mutation debe implementar `onError`.

El parámetro `error` debe estar correctamente tipado.

Dentro de `onError` siempre debe ejecutar:

```ts
apiMessagesResponsesErrorWarning(error)
```

Ejemplo

```ts
onError: (error: AxiosError) => {
  apiMessagesResponsesErrorWarning(error);
},
```

La mutation es la única capa que muestra el error al usuario: la API lo propaga sin mostrarlo (ver `api.md`) y las queries no muestran mensajes.

---

## Ejemplo completo

```ts
import { useMutation, useQueryClient } from "@tanstack/vue-query";
import { addUser } from "@/modules/users/api/users";
import type { IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";
import {
  apiMessagesResponsesSuccess,
  apiMessagesResponsesErrorWarning,
} from "@/shared/utils/functions/apiMessagesResponses";
import type { AxiosError } from "axios";

const useAddUser = () => {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (params: FormData) => addUser(params),
    onSuccess: async (data: IApiMessagesResponseSuccess) => {
      apiMessagesResponsesSuccess(data.message);
      await queryClient.invalidateQueries({ queryKey: ["users"] });
    },
    onError: (error: AxiosError) => {
      apiMessagesResponsesErrorWarning(error);
    },
  });
};

export default useAddUser;
```

Nunca:

- transformar errores
- navegar
- modificar componentes

---

## Cache

Invalidar únicamente las queries afectadas por la operación.

Nunca invalidar toda la cache.

Utilizar siempre:

```ts
queryClient.invalidateQueries({
    queryKey: [...]
})
```

---

## Retorno

Toda Mutation debe retornar directamente:

```ts
useMutation(...)
```

Nunca envolver el resultado.

Nunca retornar objetos personalizados.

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
- cerrar diálogos
- limpiar formularios
- modificar componentes

---

## Checklist

Antes de finalizar verifica:

- [ ] Consume únicamente funciones del directorio `api`
- [ ] Utiliza `useMutation`
- [ ] Define `mutationFn`
- [ ] Implementa `onSuccess`
- [ ] Implementa `onError`
- [ ] Utiliza interfaces de `@/shared/types/IApiResponses`
- [ ] Ejecuta `apiMessagesResponsesSuccess()`
- [ ] Ejecuta `apiMessagesResponsesErrorWarning()`
- [ ] Invalida únicamente las queries necesarias
- [ ] Retorna directamente `useMutation`
- [ ] No utiliza Axios
- [ ] No contiene lógica de negocio