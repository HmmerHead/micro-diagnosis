<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import '../styles/dashboard.tokens.css'
import '../styles/dashboard.css'
import { apiRequest, type DashboardData } from '../api'
import DashboardRanking from './DashboardRanking.vue'
import DashboardTypeDistribution from './DashboardTypeDistribution.vue'
import ListFilterBar from './ListFilterBar.vue'
import PaginationFeedback from './PaginationFeedback.vue'
import { useListQuery } from '../composables/useListQuery'
import { emptyPacientFilters, pacientFilterFields } from '../pacient-filters'

const data = ref<DashboardData | null>(null)
const busy = ref(true)
const error = ref('')
const { filters, setFilters, applyFilters, clearFilters, buildPath } =
  useListQuery(emptyPacientFilters())
const filterFields = computed(() =>
  pacientFilterFields(
    (data.value?.ranking_por_tipo ?? []).map((tipo) => ({
      code: tipo.tipo,
      label: tipo.label,
      opcoes: tipo.opcoes.map((opcao) => ({
        code: opcao.opcao,
        label: opcao.label,
      })),
    })),
  ),
)

async function loadDashboard() {
  busy.value = true
  error.value = ''
  try {
    data.value = await apiRequest<DashboardData>(buildPath('/dashboard'))
  } catch (cause) {
    error.value =
      cause instanceof Error ? cause.message : 'Erro ao carregar o dashboard.'
  } finally {
    busy.value = false
  }
}

async function applyDashboardFilters() {
  applyFilters()
  await loadDashboard()
}

async function clearDashboardFilters() {
  clearFilters()
  await loadDashboard()
}

onMounted(loadDashboard)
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

    <div class="dashboard-panel-layout">
      <aside class="dashboard-panel-filter">
        <ListFilterBar
          :model-value="filters"
          :fields="filterFields"
          :busy="busy"
          label="Filtrar dashboard"
          @update:model-value="setFilters"
          @apply="applyDashboardFilters"
          @clear="clearDashboardFilters"
        />
      </aside>
      <div class="dashboard-panel-content">
        <PaginationFeedback
          :loading="busy"
          :error="error"
          :initial="data === null"
          @retry="loadDashboard"
        />
        <div v-if="data" class="dashboard-panel-grid">
          <DashboardRanking :ranking="data.ranking_por_tipo" />
          <DashboardTypeDistribution :ranking="data.ranking_por_tipo" />
        </div>
      </div>
    </div>
  </section>
</template>
