# Naming Conventions

## Objetivo

Los nombres deben describir claramente su responsabilidad.

Todo el proyecto debe seguir una nomenclatura uniforme.

---

# Idioma de los nombres

- **Dominio en español:** carpetas de módulo (`solicitudes`), tipos e interfaces (`ISolicitud`) y nombres de componentes, vistas y composables propios del dominio (`SolicitudesListadoView.vue`, `useSolicitudes`).
- **Técnico en inglés:** prefijos y sufijos (`use`, `View`, `I`) y nombres genéricos de infraestructura (`api`, `composables`, `query`, `mutation`).
- **Verbos de API y mutations:** en los módulos nuevos, el verbo del dominio en español (`useCrearSolicitud`, `useGuardarSolicitud`); `users` mantiene los de la plantilla (`addUser`, `useAddUser`). Usa un solo idioma dentro de cada módulo.
- El módulo `users` está en inglés porque viene de la plantilla. Úsalo como referencia de estructura, pero nombra en español los módulos nuevos.

Los ejemplos de este documento usan `User` solo para ilustrar la forma del nombre.

---

# Componentes

PascalCase

Correcto

UserForm.vue

UserTable.vue

UserDialog.vue

---

# Views

Siempre finalizar con

View

Ejemplo

UsersView.vue

ArticleView.vue

---

# Composables

Siempre comenzar con

use

Correcto

useUsers

useAddUser

useDeleteUser

---

# API

Las funciones deben representar acciones.

Correcto

fetchUsers

fetchUser

addUser

updateUser

deleteUser

No utilizar

getData

sendRequest

callApi

---

# Variables

camelCase

Los nombres deben describir el contenido.

Incorrecto

data

obj

tmp

item

value

Correcto

users

selectedUser

searchText

pagination

---

# Booleanos

Comenzar con

is

has

can

should

Ejemplos

isLoading

hasPermission

canDelete

shouldRefresh

---

# Constantes

UPPER_SNAKE_CASE

Ejemplo

DEFAULT_PAGE_SIZE

MAX_UPLOAD_SIZE

---

# Eventos

Utilizar verbo.

Correcto

onSave

onDelete

onCancel

---

# Métodos

Comenzar con verbo.

Correcto

loadUsers

saveUser

deleteUser

filterUsers

---

