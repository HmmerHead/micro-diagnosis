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
    <button type="button" :aria-pressed="theme === 'dark'" @click="toggleTheme">
      Tema escuro
    </button>
    <p v-if="storageWarning" role="status">
      Não foi possível recuperar ou salvar a preferência de tema neste navegador.
    </p>
  </div>
</template>

<style src="../styles/theme-selector.tokens.css"></style>
<style src="../styles/theme-selector.css"></style>
