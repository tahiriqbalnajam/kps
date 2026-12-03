<template>
  <!--
    Standard header bar for list and report pages.
    Default slot: search box + filters (left). #actions slot: buttons (right),
    secondary ones as plain buttons, the main action last as type="primary".
    Styles live in styles/theme.scss (.filter-bar) so slotted content is reached.
  -->
  <div class="filter-bar">
    <div class="filter-bar__filters">
      <slot />
    </div>
    <div v-if="$slots.actions" class="filter-bar__actions">
      <slot name="actions" />
    </div>
  </div>
</template>

<script setup>
defineOptions({ name: 'FilterBar' })
</script>
