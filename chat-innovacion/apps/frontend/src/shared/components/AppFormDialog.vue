<template>
  <v-dialog persistent scrollable :model-value="props.show" :max-width="props.width">
    <v-card v-if="!props.isLoading" class="rounded-xl">
      <div class="py-5 py-sm-7 pb-0 px-4 px-sm-7 justify-center text-center">
        <span class="text-primary text-h5 text-sm-h4 font-weight-bold" style="text-wrap: initial">
          {{ props.title }}
        </span>
      </div>
      <v-card-text class="px-4 px-sm-6 py-4">
        <slot name="cardBody" />
      </v-card-text>
      <v-card-actions
        v-if="props.confirmText || props.denyText"
        class="justify-center flex-wrap ga-3 px-4 px-sm-6 pb-6 pt-2"
      >
        <v-btn
          :min-width="90"
          @click="closeDialog()"
          :text="props.denyText"
          variant="outlined"
          class="text-none"
          size="large"
          color="onSurfaceVariant"
          v-if="props.denyText"
        />
        <v-btn
          :min-width="90"
          @click="confirmAction()"
          :text="props.confirmText"
          variant="flat"
          color="primary"
          class="text-none"
          size="large"
          v-if="props.confirmText"
        />
      </v-card-actions>
    </v-card>
    <v-card v-if="props.isLoading" class="rounded-xl">
      <v-card-text class="d-flex flex-column justify-center align-center" style="min-height: 20rem">
        <v-progress-circular color="primary" :size="90" :width="10" indeterminate></v-progress-circular>
        <h3 style="margin-top: 2rem; font-size: 1.2rem; font-weight: 300">Cargando, espere un momento por favor</h3>
      </v-card-text>
    </v-card>
  </v-dialog>
</template>
<script lang="ts" setup>
const props = withDefaults(
  defineProps<{
    show: boolean;
    title: string;
    confirmText?: string;
    width?: string;
    isLoading?: boolean;
    denyText?: string;
  }>(),
  {
    show: false,
    title: "",
    confirmText: "",
    width: "750px",
    isLoading: false,
    denyText: "",
  },
);

const emit = defineEmits<{
  closeDialog: [value: false];
  confirmAction: [];
}>();

const closeDialog = () => {
  emit("closeDialog", false);
};

const confirmAction = () => {
  emit("confirmAction");
};
</script>
