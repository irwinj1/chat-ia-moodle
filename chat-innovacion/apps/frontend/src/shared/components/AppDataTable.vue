<!-- eslint-disable vue/no-v-for-template-key-on-child -->
<!-- eslint-disable vuejs-accessibility/click-events-have-key-events -->
<!-- eslint-disable vuejs-accessibility/no-static-element-interactions -->
<template>
  <div v-if="!loading">
    <div class="table-container" :style="{ overflowX: 'auto', width: '100%' }">
      <v-data-table
        v-model:items-per-page="tableState.perPage"
        v-model:expanded="computedExpanded as unknown as readonly string[]"
        hide-default-footer
        :headers="tableHeaders"
        :items="items"
        :mobile="mobile"
        :show-expand="hasExpandableRows"
        :style="{ minWidth: minTableWidth }"
        class="app-data-table"
      >
        <template
          v-for="header in customHeaderSlotHeaders"
          #[`header.${header.key}`]="slotProps"
          :key="`header-${header.key}`"
        >
          <slot :name="`header.${header.key}`" v-bind="slotProps" />
        </template>

        <template
          v-for="header in customCellHeaders"
          #[`item.${header.key}`]="{ item, index }"
          :key="`${header.key}-${valorCelda(item, 'id') ?? index}`"
        >
          <div
            class="table-cell"
            :class="{
              'cell-truncate':
                !mobile &&
                header.truncate !== false &&
                header.key !== 'number' &&
                header.key !== 'acciones' &&
                header.key !== 'actions',
              'cell-no-truncate': header.truncate === false || mobile,
            }"
            :style="getCellStyle(header)"
          >
            <slot :name="`item.${header.key}`" :value="valorCelda(item, header.key)" :item="item" :index="index">
              <span v-if="header.key === 'number'">
                {{ getRowNumber(index) }}
              </span>
              <span v-else>
                {{ valorCelda(item, header.key) }}
              </span>
            </slot>
          </div>
        </template>

        <!-- Permite al padre controlar el botón de expand por fila -->
        <template v-if="hasExpandableRows && $slots['item.data-table-expand']" #[`item.data-table-expand`]="slotProps">
          <slot name="item.data-table-expand" v-bind="slotProps" />
        </template>

        <template v-if="hasExpandableRows" #expanded-row="{ columns, item }">
          <slot name="expanded-row" :columns="columns" :item="item">
            <tr>
              <td :colspan="columns.length">
                <slot name="expanded-content" :item="item" />
              </td>
            </tr>
          </slot>
        </template>
      </v-data-table>
    </div>

    <div class="paginacion-tabla d-flex flex-column flex-sm-row flex-wrap ga-3 ga-sm-2 justify-center align-center my-6 px-3">
      <v-btn
        v-if="!mobile"
        variant="outlined"
        class="mx-2"
        color="onSurfaceVariant"
        @click="goToBeginning"
        :disabled="tableState.page === 1"
      >
        <span class="text-none">Inicio</span>
      </v-btn>

      <!--
        Sin active-color: con variant="outlined" ese prop pinta el TEXTO del
        botón activo, no su fondo, así que el número salía azul sobre el
        recuadro azul que le da el CSS. El estado activo se resuelve abajo.
      -->
      <v-pagination
        :total-visible="mobile ? 3 : 5"
        v-model="tableState.page"
        class="my-custom-pagination"
        variant="outlined"
        :length="pagesLength"
        size="35"
      />

      <v-btn
        v-if="!mobile"
        variant="outlined"
        class="mx-2"
        color="onSurfaceVariant"
        @click="goToEnd"
        :disabled="pagesLength === tableState.page || pagesLength === 0"
      >
        <span class="text-none">Final</span>
      </v-btn>

      <div style="min-width: 84px">
        <v-select
          v-model="tableState.perPage"
          :items="[5, 10, 15, 20, 25]"
          aria-label="Elementos por página"
          hide-details
          density="compact"
        />
      </div>
    </div>
  </div>

  <div v-else>
    <v-skeleton-loader type="table-row@10" />
  </div>
</template>

<script lang="ts" setup generic="T extends object">
/**
 * Genérico por el tipo de fila (`T`): `items` acepta cualquier interfaz sin extender `Item`,
 * y cada slot `item.<campo>` recibe `value` con el tipo real de ese campo e `item` como `T`.
 * Las columnas que no son campos de `T` (por ejemplo `acciones`) reciben `item` tipado.
 */
import { computed, watch, useSlots } from "vue";
import type { CSSProperties } from "vue";
import { useDisplay } from "vuetify";
import type { Header } from "@/shared/types/ITableComponent";
import { useDataTableStore } from "@/shared/stores/useDataTableStore";
import { useDataTablePagination } from "@/shared/composables/useDataTablePagination";

type SlotsColumnasVirtuales = {
  // `value` es opcional: `item.data-table-expand` recibe las props de Vuetify, sin `value`
  [columna: `item.${string}`]: ((_props: { value?: unknown; item: T; index: number }) => unknown) | undefined;
  [columna: `header.${string}`]: ((_props: Record<string, unknown>) => unknown) | undefined;
};

type SlotsCampos = {
  [K in keyof T & string as `item.${K}`]?: (_props: { value: T[K]; item: T; index: number }) => unknown;
};

defineSlots<
  SlotsColumnasVirtuales &
    SlotsCampos & {
      "expanded-row"?: (_props: { columns: unknown[]; item: T }) => unknown;
      "expanded-content"?: (_props: { item: T }) => unknown;
    }
>();

const props = withDefaults(
  defineProps<{
    tableId: string;
    headers: Header[];
    items: T[];
    hasPagination?: boolean;
    totalRows?: number;
    loading?: boolean;
    perPage?: number;
    page?: number;
    minTableWidth?: string;
    hasExpandableRows?: boolean;
    expandableIconPosition?: "start" | "end";
    singleExpand?: boolean;
  }>(),
  {
    headers: () => [],
    items: () => [],
    hasPagination: false,
    totalRows: 0,
    loading: false,
    perPage: 10,
    page: 1,
    minTableWidth: "100%",
    hasExpandableRows: false,
    expandableIconPosition: "start",
    singleExpand: false,
  },
);

const EXPAND_COLUMN_KEY = "data-table-expand";

const { mobile } = useDisplay();
const slots = useSlots();

const emit = defineEmits<{
  updatePage: [pagination: { currentPage: number; perPage: number }];
  updatePerPage: [value: number];
}>();
const expandedModel = defineModel<unknown[]>("expanded");

const dataTableStore = useDataTableStore();
const tableState = dataTableStore.getTableState(props.tableId);

// Initialize state from props if provided
if (props.page !== 1) tableState.page = props.page;
if (props.perPage !== 10) tableState.perPage = props.perPage;

const { pagesLength, goToBeginning, goToEnd, getRowNumber } = useDataTablePagination(tableState, () => props.totalRows);

const normalizeExpandedRows = (rows: unknown[] | undefined): unknown[] => {
  const currentRows = rows ?? [];
  if (!props.singleExpand || !props.hasExpandableRows || currentRows.length <= 1) {
    return currentRows;
  }
  return [currentRows[currentRows.length - 1]];
};

const computedExpanded = computed({
  get: () => expandedModel.value ?? tableState.expanded,
  set: (value) => {
    const normalized = normalizeExpandedRows(value);
    tableState.expanded = normalized;
    expandedModel.value = normalized;
  },
});

const tableHeaders = computed<Header[]>(() => {
  if (!props.hasExpandableRows) {
    return props.headers;
  }

  const hasExpandColumn = props.headers.some((header) => header.key === EXPAND_COLUMN_KEY);
  if (hasExpandColumn) {
    return props.headers;
  }

  const expandColumn: Header = {
    title: "",
    key: EXPAND_COLUMN_KEY,
    sortable: false,
    width: "48px",
  };

  return props.expandableIconPosition === "end" ? [...props.headers, expandColumn] : [expandColumn, ...props.headers];
});

const customCellHeaders = computed(() => {
  return tableHeaders.value.filter((header) => header.key !== EXPAND_COLUMN_KEY);
});

const customHeaderSlotHeaders = computed(() => {
  return customCellHeaders.value.filter((header) => Boolean(slots[`header.${header.key}`]));
});

watch([() => tableState.page, () => tableState.perPage], ([newPage, newPerPage], [, oldPerPage]) => {
  if (newPerPage !== oldPerPage && newPage !== 1) {
    tableState.page = 1;
    return;
  }
  emit("updatePage", { currentPage: newPage, perPage: newPerPage });
});

watch(
  () => props.page,
  (newPropPage) => {
    if (tableState.page !== newPropPage) {
      tableState.page = newPropPage;
    }
  },
);

watch(
  () => props.perPage,
  (val) => {
    tableState.perPage = val;
  },
);

/** Valor de una columna por su `key`; las columnas virtuales (`acciones`) no existen en la fila. */
const valorCelda = (item: T, key: string): unknown => (item as Record<string, unknown>)[key];

const getCellStyle = (header: Header): CSSProperties => {
  const style: CSSProperties = {};

  if (header.truncate === false) {
    style.whiteSpace = "normal";
    style.wordBreak = "break-word";
  }

  if (header.minWidth && !mobile.value) {
    style.minWidth = header.minWidth;
  }
  if (header.width && !mobile.value) {
    style.width = header.width;
  }
  if (!header.maxWidth) return style;

  style.maxWidth = mobile.value ? "100%" : header.maxWidth;
  return style;
};
</script>

<style scoped>
.table-container {
  overflow-x: auto;
  width: 100%;
}

.table-container::-webkit-scrollbar {
  height: 8px;
}

.table-container::-webkit-scrollbar-track {
  background: rgb(var(--v-theme-surfaceVariant));
  border-radius: 4px;
}

.table-container::-webkit-scrollbar-thumb {
  background: rgb(var(--v-theme-outlineVariant));
  border-radius: 4px;
}

.table-container::-webkit-scrollbar-thumb:hover {
  background: rgb(var(--v-theme-outline));
}

.table-cell {
  display: block;
  min-width: 0;
}

.cell-truncate {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.cell-no-truncate {
  overflow: visible;
  white-space: normal;
}
.cell-truncate > * {
  min-width: 0;
}

/*
 * Los tokens del tema son camelCase (onSurface, onPrimary, outlineVariant):
 * Vuetify genera --v-theme-<nombre tal cual>. Escribirlos con guion
 * (--v-theme-on-primary) apunta a una variable que no existe, el color cae a
 * negro y el número de la página activa queda invisible sobre el azul.
 */
:deep(.my-custom-pagination .v-pagination__item button:not(.v-btn--active)),
:deep(.my-custom-pagination .v-pagination__prev button),
:deep(.my-custom-pagination .v-pagination__next button) {
  color: rgb(var(--v-theme-onSurface)) !important;
  border-color: rgb(var(--v-theme-outlineVariant)) !important;
}

/*
 * Botón de la página activa: fondo azul y número blanco.
 *
 * Vuetify pinta el color en `.v-btn__overlay` y en `.v-btn__content`, no en el
 * botón, y con variant="outlined" el fondo es transparente. Hay que apagar el
 * overlay y forzar el contenido, o el número queda azul sobre azul.
 */
:deep(.my-custom-pagination .v-pagination__item--is-active .v-btn),
:deep(.my-custom-pagination .v-pagination__item .v-btn--active) {
  background-color: rgb(var(--v-theme-primary)) !important;
  border-color: rgb(var(--v-theme-primary)) !important;
}

:deep(.my-custom-pagination .v-pagination__item--is-active .v-btn .v-btn__overlay),
:deep(.my-custom-pagination .v-pagination__item .v-btn--active .v-btn__overlay) {
  opacity: 0 !important;
}

:deep(.my-custom-pagination .v-pagination__item--is-active .v-btn),
:deep(.my-custom-pagination .v-pagination__item--is-active .v-btn .v-btn__content),
:deep(.my-custom-pagination .v-pagination__item .v-btn--active),
:deep(.my-custom-pagination .v-pagination__item .v-btn--active .v-btn__content) {
  color: rgb(var(--v-theme-onPrimary)) !important;
  caret-color: rgb(var(--v-theme-onPrimary)) !important;
  opacity: 1 !important;
}

/*
 * Deshabilitados (Inicio/‹ en la primera página): apagados pero perceptibles.
 *
 * La regla declaraba 0.6 y el navegador medía 0.26: Vuetify aplica su propia
 * opacidad sobre `.v-btn__content`, que este selector no alcanzaba. A 0.26 el
 * botón daba 1,30:1 y parecía que no existía, en los dos temas. Se fija
 * también el hijo, que es lo que realmente se ve.
 */
:deep(.my-custom-pagination .v-btn--disabled),
:deep(.my-custom-pagination .v-btn--disabled .v-btn__content) {
  color: rgb(var(--v-theme-onSurfaceVariant)) !important;
  opacity: 0.75 !important;
}

/*
 * «Inicio» y «Final» viven FUERA de `.my-custom-pagination` — son botones
 * sueltos junto al componente, así que la regla de arriba nunca los tocaba y
 * se quedaban con el 0.26 de Vuetify: 1,30:1, invisibles en ambos temas.
 */
.paginacion-tabla :deep(.v-btn--disabled) {
  opacity: 0.75 !important;
  color: rgb(var(--v-theme-onSurfaceVariant)) !important;
}

:deep(.app-data-table th) {
  background-color: rgb(var(--v-theme-primary)) !important;
  color: rgb(var(--v-theme-onPrimary)) !important;
}
</style>
