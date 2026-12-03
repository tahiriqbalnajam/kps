<template>
  <!-- Older name for the page header bar; renders the shared FilterBar. -->
  <FilterBar>
    <slot />
    <template v-if="$slots.actions" #actions>
      <slot name="actions" />
    </template>
  </FilterBar>
</template>

<script setup>
import FilterBar from './FilterBar/index.vue'
</script>
