<script setup lang="ts">
import LoginForm from './components/LoginForm.vue'
import ThemeSelector from './components/ThemeSelector.vue'
</script>

<template>
  <div class="app">
    <header class="app-header">
      <ThemeSelector />
    </header>
    <main class="app-main">
      <LoginForm />
    </main>
  </div>
</template>
