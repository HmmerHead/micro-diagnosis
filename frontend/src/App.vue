<script setup>
import { onMounted, ref } from 'vue'

const state = ref('loading')
const health = ref(null)
const error = ref('')

onMounted(async () => {
  const baseUrl = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api/v1').replace(/\/+$/, '')

  try {
    const response = await fetch(`${baseUrl}/health`)
    if (!response.ok) {
      throw new Error(`Health request failed (HTTP ${response.status}).`)
    }
    health.value = await response.json()
    state.value = 'success'
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Unable to reach the health endpoint.'
    state.value = 'error'
  }
})
</script>

<template>
  <main>
    <h1>Service health</h1>
    <p v-if="state === 'loading'" role="status">Checking service health…</p>
    <section v-else-if="state === 'success'" aria-label="Health response">
      <p role="status">Health request succeeded.</p>
      <pre>{{ JSON.stringify(health, null, 2) }}</pre>
    </section>
    <p v-else role="alert">Could not check service health: {{ error }}</p>
  </main>
</template>
