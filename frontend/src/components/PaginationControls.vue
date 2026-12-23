<script setup lang="ts">
defineProps<{
  label: string
  currentPage: number
  lastPage: number
  total: number
  disabled?: boolean
}>()

const emit = defineEmits<{
  change: [page: number]
}>()
</script>

<template>
  <nav
    v-if="lastPage > 1"
    class="pagination-controls"
    :aria-label="label"
  >
    <button
      type="button"
      class="panel-secondary"
      :disabled="disabled || currentPage <= 1"
      @click="emit('change', currentPage - 1)"
    >
      Anterior
    </button>
    <span aria-live="polite">
      Página {{ currentPage }} de {{ lastPage }} · {{ total }} registros
    </span>
    <button
      type="button"
      class="panel-secondary"
      :disabled="disabled || currentPage >= lastPage"
      @click="emit('change', currentPage + 1)"
    >
      Próxima
    </button>
  </nav>
</template>
