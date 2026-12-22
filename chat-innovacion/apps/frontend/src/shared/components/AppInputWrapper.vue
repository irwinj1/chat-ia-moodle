<!-- eslint-disable vuejs-accessibility/label-has-for -->
<template>
  <div class="d-flex flex-column">
    <label
      v-show="props.label !== ''"
      class="text-body-2 font-weight-medium text-onSurface mb-2 cursor-pointer align-self-start"
      :for="props.id"
    >
      {{ props.label }}
    </label>

    <div class="input-content">
      <slot name="content"></slot>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  id: string;
  label?: string;
}>();

defineOptions({
  name: "InputWrapper",
});
</script>

<!-- Example
<InputWrapper id="search-input-filter" label="Buscar">
  <template #content>
    <v-text-field
      hide-details
      id="search-input-filter"
      v-model="searchInput"
      placeholder="Escriba"
      density="comfortable"
      @keydown.enter="applyFilters"
      append-inner-icon="mdi-magnify"
    ></v-text-field>
  </template>
</InputWrapper>
-->
