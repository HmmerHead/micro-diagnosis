<script setup lang="ts">
import { ref } from 'vue'
import DashboardPanel from './components/DashboardPanel.vue'
import LoginForm from './components/LoginForm.vue'
import PacientManager from './components/pacient/PacientManager.vue'
import ThemeSelector from './components/ThemeSelector.vue'

type View = 'dashboard' | 'pacients'

const csrfToken = ref<string | null>(null)
const view = ref<View>('dashboard')
</script>

<template>
  <div class="app">
    <header v-if="csrfToken === null" class="app-header">
      <ThemeSelector />
    </header>
    <main class="app-main">
      <LoginForm @session-change="csrfToken = $event">
        <template #authenticated-actions>
          <ThemeSelector />
        </template>
      </LoginForm>
      <template v-if="csrfToken !== null">
        <nav class="app-nav" aria-label="Navegação principal">
          <button type="button" :aria-current="view === 'dashboard' ? 'page' : undefined" @click="view = 'dashboard'">
            Dashboard
          </button>
          <button type="button" :aria-current="view === 'pacients' ? 'page' : undefined" @click="view = 'pacients'">
            Pacientes
          </button>
        </nav>
        <DashboardPanel v-if="view === 'dashboard'" />
        <PacientManager v-else :token="csrfToken" />
      </template>
    </main>
  </div>
</template>
