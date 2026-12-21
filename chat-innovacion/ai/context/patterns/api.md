# API Pattern

## Objetivo

Estandarizar la implementación de la capa de acceso a datos (API) del frontend.

Toda comunicación HTTP debe encapsularse dentro del directorio `api` del módulo correspondiente.

---

# Responsabilidad

La capa API es responsable únicamente de la comunicación con el backend.

Puede:

- Realizar peticiones HTTP.
- Configurar headers específicos.
- Retornar respuestas tipadas.
- Encapsular el acceso a los endpoints.

Nunca debe:

- Contener lógica de negocio.
- Transformar respuestas.
- Mostrar notificaciones.
- Manejar estado global.
- Utilizar TanStack Query.
- Utilizar Vue.
- Acceder al DOM.

---

# Ubicación

Todas las APIs deben ubicarse dentro de:

modules/<feature>/api

Ejemplo

modules/users/api/users.ts

---

# Implementación

## Cliente HTTP

Siempre utilizar la instancia oficial configurada.

```ts
import http from "@/core/api/defaultAxiosConfig";
```

Nunca crear nuevas instancias de Axios.

---

## Organización

Cada endpoint debe exponerse mediante una función exportada independiente.

Ejemplo

```ts
fetchUsers()

fetchUser()

addUser()

updateUser()

deleteUser()
```

No combinar múltiples endpoints dentro de una misma función.

---

## Tipado

Todas las funciones deben tener retorno tipado.

Utilizar las interfaces compartidas de `@/shared/types/IApiResponses`:

| Interfaz | Respuesta del backend |
|---|---|
| `IApiMessagesResponseSuccess` | `{ message }` (crear, editar, eliminar) |
| `IApiMessagesResponseSuccessWithData<T>` | `{ message, data }` |
| `IApiDataObjectResponse<T>` | `{ data }` (un registro) |
| `IApiMessagesResponsesErrorWarning` | Contrato de error (ver "Manejo de errores") |

Los listados paginados no llevan interfaz propia: `fetchWithPagination<T>()` ya devuelve `{ data: T[]; total: number }`.

Si hace falta una forma de respuesta nueva, agrégala a `IApiResponses.ts` en lugar de definirla en el módulo.

Cuando la respuesta pertenezca al dominio, reutilizar siempre los tipos del módulo.

Ejemplo

```ts
IUser

IRole

IArticle
```

Nunca utilizar:

- any
- object
- Record<string, any> cuando exista un tipo del dominio.

---

## Retorno

Las funciones deben retornar exclusivamente:

```ts
response.data
```

Nunca retornar:

```ts
response
```

ni

```ts
AxiosResponse
```

---

## Paginación

Los endpoints paginados deben utilizar la utilidad oficial.

```ts
fetchWithPagination<T>()
```

No implementar manualmente la paginación.

---

## Multipart

Cuando un endpoint reciba archivos debe configurarse:

```ts
headers: {
    "Content-Type": "multipart/form-data"
}
```

Para editar con `multipart/form-data` se usa `POST /api/<recurso>/{id}`: el backend expone esa ruta en lugar de `PUT`, porque PHP no lee archivos en un `PUT` multipart.

---

## Manejo de errores

La capa API nunca debe manejar errores de UI.

No debe:

- mostrar toast
- mostrar alerts
- mostrar dialogs

La propagación del error debe realizarse hacia TanStack Query. Quien muestra el mensaje es la mutation, en su `onError` (ver `mutation.md`); las queries no muestran mensajes.

### Contrato de error del backend

Todo error de la API llega con la forma `IApiMessagesResponsesErrorWarning` (`@/shared/types/IApiResponses`):

```json
{ "status": 422, "codigo": "VALIDACION", "message": "El nombre es obligatorio", "errors": { "nombre": ["El nombre es obligatorio"] } }
```

- `message` siempre existe y es el texto para el usuario (lo muestra `apiMessagesResponsesErrorWarning`).
- `errors` solo llega en validación (422): sirve para marcar campos del formulario.
- `codigo` permite lógica puntual (p. ej. `SIN_STOCK`) sin comparar textos.

### 401 y renovación del token

No manejar 401 en módulos ni componentes. El interceptor de `core/api/defaultAxiosConfig.ts` renueva el token vencido (`/api/auth/refresh`) y repite la petición; si no puede, cierra la sesión y redirige a `/login`.

---

# Buenas prácticas

- Mantener una única responsabilidad por función.
- Reutilizar interfaces existentes.
- Mantener nombres descriptivos.
- Mantener una función por endpoint.
- No duplicar llamadas existentes.
- Mantener la API libre de lógica de negocio.

---

# Ejemplos

## Obtener un registro

```ts
import http from "@/core/api/defaultAxiosConfig";
import type { IUser } from "@/modules/users/types/IUser";
import type { IApiDataObjectResponse } from "@/shared/types/IApiResponses";

export const fetchUser = async (id: number): Promise<IApiDataObjectResponse<IUser>> => {
  const response = await http.get(`/api/usuarios/${id}`);
  return response.data;
};
```

---

## Crear un registro

```ts
import http from "@/core/api/defaultAxiosConfig";
import type { IApiMessagesResponseSuccess } from "@/shared/types/IApiResponses";

export const addUser = async (params: FormData): Promise<IApiMessagesResponseSuccess> => {
  const response = await http.post("/api/usuarios", params, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return response.data;
};
```

---

## Paginación

```ts
import { fetchWithPagination } from "@/shared/utils/functions/fetchWithPagination";
import type { IUser } from "@/modules/users/types/IUser";

export const fetchUsers = (page: number, per_page: number, search: string) =>
  fetchWithPagination<IUser>("/api/usuarios", { page, per_page, search });
```

Referencia completa: `apps/frontend/src/modules/users/api/users.ts`.

---

# Checklist

Antes de finalizar verifica:

- [ ] Utiliza `defaultAxiosConfig`.
- [ ] Está ubicado en `modules/<feature>/api`.
- [ ] Existe una función por endpoint.
- [ ] Todas las funciones están tipadas.
- [ ] Utiliza las interfaces de `@/shared/types/IApiResponses`.
- [ ] Reutiliza tipos del dominio.
- [ ] No utiliza `any`.
- [ ] Retorna `response.data`.
- [ ] Utiliza `fetchWithPagination` cuando corresponde.
- [ ] Configura multipart correctamente.
- [ ] No utiliza TanStack Query.
- [ ] No contiene lógica de negocio.
- [ ] No transforma respuestas.