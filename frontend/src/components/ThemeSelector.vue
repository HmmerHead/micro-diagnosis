<script setup lang="ts">
import { ref } from 'vue'

type Theme = 'light' | 'dark'

const storageKey = 'micro-diagnosis-theme'
const theme = ref<Theme>('light')
const storageWarning = ref(false)

try {
  const savedTheme = window.localStorage.getItem(storageKey)
  if (savedTheme === 'light' || savedTheme === 'dark') {
    theme.value = savedTheme
  } else if (savedTheme !== null) {
    storageWarning.value = true
  }
} catch {
  storageWarning.value = true
}

document.documentElement.dataset.theme = theme.value

function toggleTheme(): void {
  theme.value = theme.value === 'light' ? 'dark' : 'light'
  document.documentElement.dataset.theme = theme.value

  try {
    window.localStorage.setItem(storageKey, theme.value)
    storageWarning.value = false
  } catch {
    storageWarning.value = true
  }
}
</script>

<template>
  <div class="theme-selector">
    <button
      type="button"
      :aria-label="
        theme === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro'
      "
      :title="theme === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro'"
      :aria-pressed="theme === 'dark'"
      @click="toggleTheme"
    >
      <svg v-if="theme === 'dark'" aria-hidden="true" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2" />
        <path
          d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"
          fill="none"
          stroke="currentColor"
          stroke-linecap="round"
          stroke-width="2"
        />
      </svg>
      <svg v-else aria-hidden="true" viewBox="0 0 24 24">
        <path
          d="M20.5 15.2A8.5 8.5 0 0 1 8.8 3.5 8.5 8.5 0 1 0 20.5 15.2Z"
          fill="none"
          stroke="currentColor"
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
        />
      </svg>
    </button>
    <p v-if="storageWarning" role="status">
      Não foi possível recuperar ou salvar a preferência de tema neste navegador.
    </p>
  </div>
</template>

<style src="../styles/theme-selector.tokens.css"></style>
<style src="../styles/theme-selector.css"></style>
