<script setup lang="ts">
defineProps<{
  loading: boolean
  error: string
  initial?: boolean
}>()

defineEmits<{
  retry: []
}>()
</script>

<template>
  <div v-if="loading || error" class="pagination-feedback">
    <p
      v-if="loading"
      class="panel-muted"
      role="status"
      aria-live="polite"
    >
      {{ initial ? 'Carregando pacientes…' : 'Atualizando a lista…' }}
    </p>
    <div v-else class="pagination-feedback-error">
      <p class="panel-notice" role="alert">{{ error }}</p>
      <button type="button" class="panel-secondary" @click="$emit('retry')">
        Tentar novamente
      </button>
    </div>
  </div>
</template>
