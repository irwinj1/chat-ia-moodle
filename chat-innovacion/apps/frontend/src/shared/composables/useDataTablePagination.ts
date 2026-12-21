import { computed } from "vue";
import type { DataTableState } from "@/shared/stores/useDataTableStore";

export const useDataTablePagination = (state: DataTableState, totalRows: () => number) => {
  const pagesLength = computed(() => Math.ceil(totalRows() / state.perPage) || 1);

  const goToBeginning = () => {
    state.page = 1;
  };

  const goToEnd = () => {
    state.page = pagesLength.value;
  };

  const getRowNumber = (index: number) => {
    return (state.page - 1) * state.perPage + index + 1;
  };

  return {
    pagesLength,
    goToBeginning,
    goToEnd,
    getRowNumber,
  };
};
