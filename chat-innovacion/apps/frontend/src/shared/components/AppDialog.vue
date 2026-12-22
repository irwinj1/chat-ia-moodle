<template>
  <v-dialog persistent :model-value="props.show" max-width="750">
    <v-card class="rounded-xl">
      <v-card-actions v-if="showCloseBtn">
        <v-btn variant="text" color="onSurfaceVariant" icon="mdi-close" @click="closeDialog()"></v-btn>
      </v-card-actions>
      <v-row class="px-4 px-sm-6 ma-0">
        <v-col cols="12" sm="12">
          <v-card-text class="justify-center pa-0" :class="showCloseBtn ? '' : 'mt-6'">
            <slot v-if="$slots.title" name="title"></slot>
            <p v-else class="text-h5 text-sm-h4 text-center font-weight-semibold text-primary">
              {{ props.title }}
            </p>
          </v-card-text>
          <v-card-text class="d-flex justify-center pa-0">
            <p class="text-title-medium text-center text-primary">{{ props.message }}</p>
          </v-card-text>
          <v-card-text class="d-flex justify-center pa-0">
            <p class="text-body-large text-onSurface text-center">{{ props.question }}</p>
          </v-card-text>
        </v-col>
      </v-row>

      <v-card-actions class="justify-center flex-wrap ga-3 px-4 my-6">
        <v-btn
          variant="outlined"
          class="text-none"
          :disabled="loadingConfirmBtn"
          size="large"
          color="onSurfaceVariant"
          :text="cancelText"
          @click="closeDialog()"
        >
        </v-btn>
        <v-btn
          class="text-none"
          v-if="showConfirmButton"
          :loading="loadingConfirmBtn"
          :disabled="loadingConfirmBtn"
          variant="flat"
          color="primary"
          size="large"
          @click="confirmAction()"
          >{{ props.confirmText }}
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script lang="ts" setup>
const props = withDefaults(
  defineProps<{
    show: boolean;
    title?: string;
    message?: string;
    question: string;
    icon?: string;
    confirmText?: string;
    loadingConfirmBtn?: boolean;
    cancelText?: string;
    showConfirmButton?: boolean;
    showCloseBtn?: boolean;
  }>(),
  {
    show: false,
    title: "",
    message: "",
    icon: "mdi-information-outline",
    confirmText: "Ok",
    loadingConfirmBtn: false,
    cancelText: "Cancelar",
    showConfirmButton: false,
    showCloseBtn: true,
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
  if (props.loadingConfirmBtn) return;
  emit("confirmAction");
};
</script>
