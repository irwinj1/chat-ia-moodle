# Vue Pattern

## Objetivo

Estandarizar la implementación de componentes Vue dentro del proyecto.

Todo componente debe seguir la arquitectura, convenciones y patrones definidos para garantizar consistencia, reutilización y mantenibilidad.

---

# Responsabilidad

Un componente Vue es responsable únicamente de representar la interfaz de usuario y encapsular el comportamiento visual asociado.

Puede:

- Renderizar información.
- Recibir datos mediante Props.
- Emitir eventos.
- Manejar estado visual local.
- Consumir composables.
- Utilizar componentes compartidos.

Nunca debe:

- Realizar llamadas HTTP.
- Acceder directamente a la API.
- Contener lógica de negocio.
- Manipular directamente el estado global salvo que sea su responsabilidad.
- Manipular directamente el cache de TanStack Query.
- Duplicar funcionalidades existentes.

---

# Ubicación

Los componentes deben ubicarse según su responsabilidad.

## Componentes del módulo

Cuando el componente pertenece únicamente a un módulo:

```text
modules/<feature>/components
```

Ejemplo:

```text
modules/users/components/UserCard.vue
```

## Componentes compartidos

Cuando el componente puede reutilizarse por dos o más módulos:

```text
shared/components
```

Ejemplo:

```text
shared/components/AppCard.vue
```

---

# Implementación

## Framework

Todo componente debe utilizar:

- Vue 3
- Composition API
- `<script setup>`
- TypeScript

No utilizar:

- Options API

---

## Organización

Los bloques del archivo van en este orden (igual que en `ai/context/conventions/vue.md`):

1. `<template>`
2. `<script setup lang="ts">`
3. `<style scoped>` (solo si hace falta)

Dentro de `<script setup>`, el código va en este orden (las mismas 12 secciones de "Organización del script" en `ai/context/conventions/vue.md`; las que no apliquen se dejan con su comentario vacío, como en `UsersView.vue`):

1. Imports

2. Types

3. Props

4. Emits

5. Stores

6. Router

7. Composables

8. Reactive State

9. Computed

10. Watch

11. Methods

12. Lifecycle

---

## Props

Siempre utilizar:

```ts
defineProps()
```

Las props deben:

- Estar tipadas.
- Reutilizar interfaces existentes.
- Reutilizar tipos del dominio cuando existan.

Nunca utilizar:

- any

---

## Emits

Siempre utilizar:

```ts
defineEmits()
```

Los eventos deben representar acciones.

Ejemplos:

- save
- cancel
- update
- delete
- select

Evitar nombres ambiguos.

---

## Imports

Siempre utilizar el alias del proyecto.

```ts
@/
```

Los tipos deben importarse utilizando:

```ts
import type
```

Evitar rutas relativas largas.

---

## UI Wrappers (Componentes Base)

Todo componente o vista debe consumir los wrappers compartidos del proyecto en lugar de los componentes directos de Vuetify.

**Controles de entrada:**
- Utilizar siempre `<AppInputWrapper />` para `v-text-field`, `v-select`, `v-autocomplete`, `v-combobox`, `v-textarea`, `v-file-input` o equivalente.
- No utilizar directamente componentes de entrada de Vuetify salvo que exista una justificación funcional.

**Tablas de datos:**
- Utilizar siempre `<AppDataTable />`. Nunca usar `v-data-table` directamente.

**Diálogos y Modales:**
- Utilizar `<AppFormDialog />` para formularios emergentes y para mostrar datos de solo lectura (contenido en `#cardBody`).
- Utilizar `<AppDialog />` para confirmaciones y avisos breves (un título y uno o dos textos).

> **Nota Importante:** Los componentes base compartidos (`AppDataTable`, `AppDialog`, `AppFormDialog`, `AppInputWrapper`, etc.) están configurados para importarse **automáticamente** a nivel global. **NO** deben ser importados explícitamente en el bloque `<script>` de ningún archivo Vue ni referenciados en los imports de los ejemplos. Un componente nuevo en `shared/components/` se registra solo en ejecución (`core/plugins/globalComponents.ts`), pero `vue-tsc` no lo conoce hasta que se agrega a `GlobalComponents` en `apps/frontend/src/global.d.ts` (`NuevoComponente: typeof NuevoComponente;`, con su `import type`). Sin esa línea el type-check no valida sus props, eventos ni slots.

### Firmas reales de los wrappers globales

Antes de usar estos componentes, verificar que las props, eventos y slots coincidan con la tabla. Cualquier prop o evento que no esté aquí **no existe** y hará fallar el `type-check`.

| Componente | Props reales (`defineProps`) | Eventos reales (`defineEmits`) | Slots reales |
|---|---|---|---|
| `AppDataTable` | `tableId: string` *(obligatorio)*, `headers: Header[]`, `items: T[]` *(genérico: cualquier interfaz, sin extender `Item`)*, `hasPagination?: boolean`, `totalRows?: number`, `loading?: boolean`, `perPage?: number`, `page?: number`, `minTableWidth?: string`, `hasExpandableRows?: boolean`, `expandableIconPosition?: "start" \| "end"`, `singleExpand?: boolean`, `expanded?: unknown[]` (`defineModel`) | `updatePage` (`{ currentPage, perPage }`), `updatePerPage`, `update:expanded` | `header.<key>`, `item.<key>`, `item.data-table-expand`, `expanded-row`, `expanded-content` |
| `AppDialog` | `show: boolean`, `title?: string`, `message?: string` *(texto destacado bajo el título)*, `question: string` *(texto principal; en una confirmación, la pregunta)*, `icon?: string`, `confirmText?: string`, `loadingConfirmBtn?: boolean`, `cancelText?: string`, `showConfirmButton?: boolean` *(debe ser `true` para mostrar el botón de confirmar; por defecto `false`)*, `showCloseBtn?: boolean` | `closeDialog` (`false`), `confirmAction` | `title` |
| `AppFormDialog` | `show: boolean`, `title: string`, `confirmText?: string` *(requerido para mostrar el botón de confirmar)*, `denyText?: string` *(es el único botón para cerrarlo: sin `denyText` el diálogo no se puede cerrar)*, `isLoading?: boolean`, `width?: string` | `closeDialog` (`false`), `confirmAction` | `cardBody` |
| `AppInputWrapper` | `id: string` *(obligatorio)*, `label?: string` | — | `content` |

> `Header` se importa de `@/shared/types/ITableComponent`.
>
> **`AppDataTable` es genérico por el tipo de fila.** Con `:items="usuarios"` (`IUser[]`), el slot `item.email` recibe `value` como `IUser["email"]` e `item` como `IUser`; no hacen falta conversiones (`as`). Las columnas que no son campos de la interfaz (por ejemplo `acciones`) reciben `item` tipado y `value` como `unknown`: usa `item.<campo>`.
>
> **Los dos diálogos ya son `persistent`:** no se cierran al hacer clic fuera ni con Escape. No se agrega una prop para eso; esa prop no existe y falla el `type-check`.
>
> **Qué diálogo usar:**
> - Confirmar una acción (eliminar, enviar): `AppDialog` con `question` (la pregunta), `showConfirmButton` y `@confirm-action`.
> - Formulario: `AppFormDialog` con los campos en `#cardBody`, `confirmText` y `denyText`.
> - Mostrar datos de solo lectura (un "Ver detalle"): `AppFormDialog` con los datos en `#cardBody`, `denyText="Cerrar"` y sin `confirmText`. No se reparten los datos en `message` y `question` de `AppDialog`: son textos sueltos sin etiqueta.
>
> **Atributos HTML en componentes.** `vue-tsc` rechaza props que el componente no declara. Los atributos HTML de uso común (`id`, `aria-*`, `data-*`, `name`, `min`, `max`, `maxlength`, `@keydown`, `@input`…) están permitidos en `src/global.d.ts` (`ComponentCustomProps`). Si un atributo legítimo falla, se agrega ahí; no se desactiva `checkUnknownProps`.

---

## Estado

El estado local debe manejarse mediante:

- ref
- reactive
- computed
- watch

El estado global debe obtenerse mediante los Stores correspondientes.

---

## Composables

Toda lógica reutilizable debe delegarse a composables.

El componente únicamente debe consumirlos.

No implementar lógica reutilizable directamente dentro del componente.

---

## Comunicación

Los componentes deben comunicarse mediante:

- Props
- Emits

Evitar comunicación implícita entre componentes.

---

# Buenas prácticas

- Mantener una única responsabilidad por componente.
- Preferir componentes pequeños y reutilizables.
- Reutilizar componentes existentes antes de crear nuevos.
- Parametrizar antes de duplicar componentes.
- Mantener nombres descriptivos.
- Extraer lógica compleja hacia composables.
- Mantener el Template lo más declarativo posible.
- Evitar componentes excesivamente grandes.

Si un componente:

- supera aproximadamente 250 líneas,
- contiene múltiples responsabilidades,
- puede dividirse en piezas reutilizables,

debe proponerse una refactorización.

---

# Ejemplos

## Props

```ts
interface Props {
    user: IUser;
    loading?: boolean;
}

const props = defineProps<Props>();
```

---

## Emits

```ts
const emit = defineEmits<{
    save: [];
    cancel: [];
    select: [id: number];
}>();
```

---

## AppInputWrapper

```vue
<AppInputWrapper id="user-name" label="Nombre">
    <template #content>
        <v-text-field
            id="user-name"
            v-model="form.name"
            variant="outlined"
            hide-details
        />
    </template>
</AppInputWrapper>
```

---

## AppFormDialog

```vue
<AppFormDialog
    :show="isFormOpen"
    title="Crear usuario"
    confirmText="Guardar"
    denyText="Cancelar"
    @close-dialog="isFormOpen = false"
    @confirm-action="onSave"
>
    <template #cardBody>
        <!-- campos del formulario -->
    </template>
</AppFormDialog>
```

---

## Consumo de composables

```ts
import useUsers from "@/modules/users/composables/query/useUsers";

const { data: usersData, isLoading } = useUsers(queryParams);
```

---

# Checklist

Antes de finalizar verifica:

- [ ] Utiliza Vue 3.
- [ ] Utiliza Composition API.
- [ ] Utiliza `<script setup>`.
- [ ] Utiliza TypeScript.
- [ ] Mantiene el orden definido para el componente.
- [ ] Props correctamente tipadas.
- [ ] Emits correctamente tipados.
- [ ] Utiliza `@/` para los imports.
- [ ] Utiliza `import type` cuando corresponde.
- [ ] Utiliza `AppInputWrapper` (con `id` y slot `#content`) para controles de entrada.
- [ ] Utiliza `AppDataTable`, `AppDialog` y `AppFormDialog` con las props y eventos de la tabla de firmas.
- [ ] No contiene llamadas HTTP.
- [ ] No contiene lógica de negocio.
- [ ] La lógica reutilizable fue extraída a composables.
- [ ] Mantiene una única responsabilidad.
- [ ] El componente se ubica en el directorio correcto.
- [ ] Se reutilizaron componentes existentes cuando fue posible.
