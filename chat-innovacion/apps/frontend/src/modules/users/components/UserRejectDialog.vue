<template>
  <AppFormDialog
    :show="modelValue"
    title="Rechazar solicitud"
    :is-loading="rechazarMutation.isPending.value"
    confirm-text="Rechazar solicitud"
    deny-text="Cancelar"
    @confirm-action="confirmarRechazo"
    @close-dialog="cerrar"
  >
    <template #cardBody>
      <div v-if="user" class="pa-1">
        <p class="text-body-2 text-onSurfaceVariant mb-4">
          Se rechazará la solicitud de <strong>{{ user.nombre }}</strong> ({{ user.email }}). La cuenta no será
          activada y el correo podrá volver a enviar una nueva solicitud más adelante.
        </p>

        <AppInputWrapper id="motivo-rechazo" label="Motivo del rechazo (opcional)">
          <template #content>
            <v-textarea
              v-model="motivo"
              rows="3"
              counter="500"
              maxlength="500"
              placeholder="Ej. Correo institucional pendiente de verificación"
              aria-label="Motivo del rechazo"
            />
          </template>
        </AppInputWrapper>
      </div>
    </template>
  </AppFormDialog>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";
import { useRechazarSolicitud } from "@/modules/users/composables/mutation/useSolicitudesUsuario";
import type { IUser } from "@/modules/users/types/IUser";

const props = defineProps<{
  modelValue: boolean;
  user: IUser | null;
}>();

const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  rejected: [];
}>();

const rechazarMutation = useRechazarSolicitud();
const motivo = ref("");

watch(
  () => props.modelValue,
  (open) => {
    if (open) motivo.value = "";
  },
);

const cerrar = () => {
  emit("update:modelValue", false);
};

const confirmarRechazo = async () => {
  if (!props.user) return;
  try {
    await rechazarMutation.mutateAsync({ id: props.user.id, motivo: motivo.value.trim() || null });
    emit("rejected");
    cerrar();
  } catch {}
};
</script>
