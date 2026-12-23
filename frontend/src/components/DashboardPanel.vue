<script setup lang="ts">
import { onMounted, ref } from 'vue'
import '../styles/dashboard.tokens.css'
import '../styles/dashboard.css'
import { apiRequest, type DashboardData } from '../api'
import DashboardPacientList from './DashboardPacientList.vue'
import DashboardRanking from './DashboardRanking.vue'
import DashboardTypeDistribution from './DashboardTypeDistribution.vue'
import PaginationFeedback from './PaginationFeedback.vue'
import { useListQuery } from '../composables/useListQuery'
import { emptyPacientFilters } from '../pacient-filters'

const data = ref<DashboardData | null>(null)
const busy = ref(true)
const error = ref('')
const {
  filters,
  requestedPage,
  setFilters,
  setRequestedPage,
  applyFilters,
  clearFilters,
  buildPath,
} = useListQuery(emptyPacientFilters())

async function loadPage(page = 1) {
  setRequestedPage(page)
  busy.value = true
  error.value = ''
  try {
    const path = buildPath('/dashboard', page)
    const next = await apiRequest<DashboardData>(path)
    if (
      next.pacientes.data.length === 0 &&
      next.pacientes.current_page > next.pacientes.last_page
    ) {
      setRequestedPage(next.pacientes.last_page)
      const fallbackPath = buildPath('/dashboard')
      data.value = await apiRequest<DashboardData>(fallbackPath)
      return
    }
    data.value = next
  } catch (cause) {
    error.value =
      cause instanceof Error ? cause.message : 'Erro ao carregar o dashboard.'
  } finally {
    busy.value = false
  }
}

async function applyListingFilters() {
  applyFilters()
  await loadPage(1)
}

async function clearListingFilters() {
  clearFilters()
  await loadPage(1)
}

onMounted(() => loadPage(1))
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

    <PaginationFeedback
      :loading="busy"
      :error="error"
      :initial="data === null"
      @retry="loadPage(requestedPage)"
    />
    <div v-if="data" class="dashboard-panel-grid">
      <DashboardRanking :ranking="data.ranking_por_tipo" />
      <DashboardTypeDistribution :ranking="data.ranking_por_tipo" />
      <DashboardPacientList
        :pagination="data.pacientes"
        :total="data.total"
        :filters="filters"
        :busy="busy"
        @update:filters="setFilters"
        @apply-filters="applyListingFilters"
        @clear-filters="clearListingFilters"
        @change="loadPage"
      />
    </div>
  </section>
</template>
