# Vue Conventions

## Objetivo

Este documento define las convenciones obligatorias para cualquier archivo `.vue` del proyecto.

Aplica para:

- Views
- Componentes de módulos
- Componentes compartidos
- Layouts

Estas reglas son obligatorias y no deben modificarse sin actualizar la documentación del proyecto.

---

# Tecnologías

Todos los archivos Vue deben utilizar:

- Vue 3
- Composition API
- `<script setup>`
- TypeScript

Nunca utilizar:

- Options API
- JavaScript
- Decorators

Correcto

```vue
<script setup lang="ts">

</script>
```

Incorrecto

```vue
<script>

export default {

}
</script>
```

---

# Orden del archivo

Todos los componentes deben mantener el siguiente orden.

```vue
<template>

</template>

<script setup lang="ts">

</script>

<style scoped>

</style>
```

Si el componente no necesita estilos, omitir completamente el bloque `<style>`.

---

# Organización del script

El código debe escribirse siempre en este orden.

1 Imports

2 Types

3 Props

4 Emits

5 Stores

6 Router

7 Composables

8 Reactive State

9 Computed

10 Watch

11 Methods

12 Lifecycle

Ejemplo

```ts
import ...

type ...

const props ...

const emit ...

const authStore ...

const route ...

const { data } = useUsers()

const search = ref("")

const users = computed(...)

watch(...)

const save = () => {}

onMounted(...)
```

Nunca alterar este orden.

---

# Imports

Utilizar siempre alias.

Correcto

```ts
import AppButton from "@/shared/components/AppButton.vue"
```

Incorrecto

```ts
import AppButton from "../../../../components/AppButton.vue"
```

Agrupar imports.

Orden

1 Vue

2 Librerías externas

3 Core

4 Shared

5 Module

---

# Props

Siempre utilizar defineProps.

Correcto

```ts
const props = defineProps<Props>()
```

No utilizar props implícitas.

---

# Emits

Siempre utilizar defineEmits.

```ts
const emit = defineEmits<{
    save:[]
}>()
```

---

# Reactive State

Siempre utilizar

ref

reactive

computed

Nunca almacenar información derivada dentro de un ref.

Utilizar computed.

---

# Computed

Toda transformación derivada debe realizarse mediante computed.

No duplicar estado.

---

# Watch

Utilizar watch únicamente cuando exista un efecto secundario.

Nunca utilizar watch para reemplazar computed.

---

# Lifecycle

Los hooks deben declararse al final del script.

Orden

onBeforeMount

onMounted

onBeforeUnmount

onUnmounted

---

# Métodos

Los métodos deben ser funciones flecha.

Correcto

```ts
const save = () => {}
```

Incorrecto

```ts
function save() {}
```

---

# Eventos

Los nombres deben expresar una acción.

Ejemplo

```ts
handleSave()

handleDelete()

handleSearch()
```

Evitar

```ts
click()

test()

action()
```

---

# Template

Mantener el template limpio.

Nunca colocar lógica compleja.

Incorrecto

```vue
{{ users.filter(...).sort(...).map(...) }}
```

Correcto

```ts
const filteredUsers = computed(...)
```

---

# Condicionales

Preferir

v-if

sobre expresiones largas.

Extraer lógica a computed.

---

# Listas

Siempre utilizar una key estable.

Incorrecto

```vue
:key="index"
```

Correcto

```vue
:key="user.id"
```

---

# HTTP

Los archivos Vue nunca realizan peticiones HTTP.

Siempre consumen composables.

Correcto

```ts
const { data } = useUsers(params)
```

Incorrecto

```ts
await axios.get(...)
```

---

# TanStack Query

Los archivos Vue únicamente consumen:

- useQuery
- useMutation

Nunca implementan lógica de cache.

Nunca llaman QueryClient.

---

# Stores

Consumir únicamente stores cuando sea necesario.

No utilizar Pinia para reemplazar datos obtenidos mediante TanStack Query.


---

# Componentes Base (Shared)

Para mantener la consistencia visual y de comportamiento en toda la aplicación, está estrictamente prohibido usar componentes crudos de Vuetify para tablas y modales en cualquier archivo `.vue`. 

Siempre debes utilizar los envoltorios (wrappers) del proyecto:
- Utilizar `<AppDataTable />` en lugar de `v-data-table`.
- Utilizar `<AppDialog />` para confirmaciones y avisos breves (un título y uno o dos textos).
- Utilizar `<AppFormDialog />` para modales con formulario o con datos de solo lectura ("Ver detalle"), con el contenido en `#cardBody`.
- Utilizar `<AppInputWrapper />` para controles de entrada.

> **Nota Importante:** Todos los componentes dentro de `shared/components` (como `AppDataTable`, `AppDialog`, `AppFormDialog`, `AppInputWrapper`, etc.) están configurados con auto-import global. **Nunca** los importes explícitamente en tus archivos (ej. `import AppDataTable from '@/shared/components/AppDataTable.vue'` es incorrecto y no debe hacerse). Un componente nuevo de `shared/components/` también se declara en `GlobalComponents` (`src/global.d.ts`) para que el type-check valide sus props; ver `ai/context/patterns/vue-component.md`, "Firmas reales de los wrappers globales".

---

# Responsabilidades

Una View coordina la pantalla.

Debe:

- consumir composables
- consumir stores
- reaccionar a eventos
- abrir diálogos
- navegar

No debe:

- realizar HTTP
- transformar respuestas
- invalidar cache
- contener lógica de negocio

---

# Componentes

Los componentes deben ser lo más pequeños posible.

Si un componente supera aproximadamente 250 líneas, evaluar dividirlo.

---

# Estilos

Priorizar Vuetify.

Evitar estilos inline.

Utilizar scoped siempre que sea posible.

---

# Manejo de errores

Los errores deben manejarse desde la View.

No desde la API.

No se deja `console.log`, `console.error` ni ningún `console.*` en el código: ESLint los rechaza (`no-console`) y el lint falla. Los errores de la API se muestran con `apiMessagesResponsesErrorWarning` en el `onError` de la mutación; para depurar se usan las herramientas del navegador y se quita antes del commit.

---

# Naming

Variables

camelCase

Funciones

camelCase

Componentes

PascalCase

Props

camelCase

Eventos

camelCase

---

# Checklist

Antes de finalizar cualquier archivo Vue verifica:

- [ ] Usa `<script setup lang="ts">`
- [ ] Sigue el orden oficial del script
- [ ] Usa alias `@/`
- [ ] No hay imports relativos (ESLint los rechaza)
- [ ] No realiza peticiones HTTP
- [ ] No deja `console.*`
- [ ] Consume composables
- [ ] No contiene lógica de negocio
- [ ] El template está limpio
- [ ] Utiliza computed para datos derivados
- [ ] Utiliza keys estables en listas
- [ ] Utiliza los Componentes Base (AppDataTable, AppDialog, AppFormDialog)
- [ ] Sigue la arquitectura del proyecto