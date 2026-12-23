<script setup lang="ts">
defineProps<{
  title: string
  description?: string
  wide?: boolean
}>()
</script>

<template>
  <section class="dashboard-section" :class="{ 'dashboard-section-wide': wide }">
    <header class="dashboard-section-header">
      <h3>{{ title }}</h3>
      <p v-if="description" class="panel-muted">{{ description }}</p>
    </header>
    <slot />
  </section>
</template>
