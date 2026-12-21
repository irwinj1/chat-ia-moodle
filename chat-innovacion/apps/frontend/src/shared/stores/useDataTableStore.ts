import { defineStore } from "pinia";
import { reactive } from "vue";

export interface DataTableState {
  page: number;
  perPage: number;
  expanded: unknown[];
}

export const useDataTableStore = defineStore("dataTable", () => {
  const tables = reactive<Record<string, DataTableState>>({});

  const getTableState = (tableId: string) => {
    if (!tables[tableId]) {
      tables[tableId] = {
        page: 1,
        perPage: 10,
        expanded: [],
      };
    }
    return tables[tableId];
  };

  return {
    tables,
    getTableState,
  };
});
