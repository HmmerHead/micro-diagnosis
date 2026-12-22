<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { apiRequest, type DashboardData, tipoLabel } from '../api'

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
  <section class="panel" aria-labelledby="dashboard-title">
    <h2 id="dashboard-title">Dashboard</h2>
    <p v-if="busy" class="panel-muted">Carregando…</p>
    <p v-else-if="error" class="panel-notice" role="alert">{{ error }}</p>
    <template v-else-if="data">
      <p class="panel-total">
        <strong>{{ data.total }}</strong>
        {{ data.total === 1 ? 'paciente' : 'pacientes' }}
      </p>

      <h3>Ranking por tipo</h3>
      <ol class="rank" aria-label="Ranking por tipo">
        <li v-for="item in data.ranking_por_tipo" :key="item.tipo" class="rank-item">
          <span class="rank-position">{{ item.posicao }}º</span>
          <span class="rank-label">Tipo {{ item.label }}</span>
          <span class="rank-total">{{ item.total }}</span>
        </li>
      </ol>

      <h3>Pacientes por tipo</h3>
      <p v-if="data.pacientes.length === 0" class="panel-muted">
        Nenhum paciente cadastrado.
      </p>
      <ol v-else class="rank" aria-label="Pacientes por tipo">
        <li v-for="pacient in data.pacientes" :key="pacient.id" class="rank-item">
          <span class="rank-position">{{ tipoLabel(pacient.tipo) }}</span>
          <span class="rank-label">{{ pacient.name }}</span>
          <span class="rank-total">{{ pacient.age }} anos</span>
        </li>
      </ol>
    </template>
  </section>
</template>

<style src="../styles/panel.tokens.css"></style>
<style src="../styles/panel.css"></style>
