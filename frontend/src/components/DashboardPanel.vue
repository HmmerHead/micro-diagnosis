<script setup lang="ts">
import { onMounted, ref } from 'vue'
import '../styles/dashboard.tokens.css'
import '../styles/dashboard.css'
import { apiRequest, type DashboardData } from '../api'
import DashboardPacientList from './DashboardPacientList.vue'
import DashboardRanking from './DashboardRanking.vue'
import DashboardTypeDistribution from './DashboardTypeDistribution.vue'

const data = ref<DashboardData | null>(null)
const busy = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    data.value = await apiRequest<DashboardData>('/dashboard')
  } catch (cause) {
    error.value =
      cause instanceof Error ? cause.message : 'Erro ao carregar o dashboard.'
  } finally {
    busy.value = false
  }
})
</script>

<template>
  <section class="panel dashboard-panel" aria-labelledby="dashboard-title">
    <header class="dashboard-panel-header">
      <div>
        <p class="dashboard-panel-eyebrow">Visão geral</p>
        <h2 id="dashboard-title">Dashboard</h2>
      </div>
      <p class="panel-muted">Acompanhe seus pacientes e a distribuição entre os tipos.</p>
    </header>

    <p v-if="busy" class="panel-muted">Carregando…</p>
    <p v-else-if="error" class="panel-notice" role="alert">{{ error }}</p>
    <div v-else-if="data" class="dashboard-panel-grid">
      <DashboardRanking :ranking="data.ranking_por_tipo" />
      <DashboardTypeDistribution :ranking="data.ranking_por_tipo" />
      <DashboardPacientList :pacients="data.pacientes" :total="data.total" />
    </div>
  </section>
</template>

<style src="../styles/panel.tokens.css"></style>
<style src="../styles/panel.css"></style>
