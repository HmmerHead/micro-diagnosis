<script setup lang="ts">
defineProps<{
  label: string
}>()
</script>

<template>
  <section class="collapsible-list" :aria-label="label">
    <div class="collapsible-list-filter">
      <slot name="filter" />
    </div>
    <div class="collapsible-list-content">
      <slot />
    </div>
  </section>
</template>
