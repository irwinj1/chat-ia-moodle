<template>
  <AppDialog
    :show="modelValue"
    title="Eliminar Usuario"
    question="¿Estás seguro que deseas eliminar este usuario? Esta acción no se puede deshacer."
    confirm-text="Eliminar"
    :show-confirm-button="true"
    :loading-confirm-btn="isDeleting"
    @confirm-action="confirmDelete"
    @close-dialog="closeDialog"
  />
</template>

<script setup lang="ts">
// 1 Imports
import type { IUser } from "@/modules/users/types/IUser";
import useDeleteUser from "@/modules/users/composables/mutation/useDeleteUser";

// 2 Types
// 3 Props
const props = defineProps<{
  modelValue: boolean;
  user: IUser | null;
}>();

// 4 Emits
const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  deleted: [];
}>();

// 5 Stores
// 6 Router

// 7 Composables
const { mutateAsync: deleteUserMutation, isPending: isDeleting } = useDeleteUser();

// 8 Reactive State
// 9 Computed
// 10 Watch
// 11 Methods
const closeDialog = () => {
  emit("update:modelValue", false);
};

const confirmDelete = async () => {
  if (!props.user) return;
  try {
    await deleteUserMutation(props.user.id);
    emit("deleted");
    closeDialog();
  } catch {}
};

// 12 Lifecycle
</script>
