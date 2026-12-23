<script setup lang="ts">
import type { Pacient, Paginated } from '../api'
import { tipoLabel } from '../api'
import PaginationControls from './PaginationControls.vue'
import DashboardSection from './DashboardSection.vue'

defineProps<{
  pagination: Paginated<Pacient>
  total: number
  busy?: boolean
}>()

defineEmits<{
  change: [page: number]
}>()
</script>

<template>
  <DashboardSection class="dashboard-pacient-list" title="Pacientes por tipo" wide>
    <p class="dashboard-pacient-list-total" aria-label="Total de pacientes">
      <strong>{{ total }}</strong>
      <span>{{ total === 1 ? 'paciente cadastrado' : 'pacientes cadastrados' }}</span>
    </p>
    <p v-if="pagination.data.length === 0" class="panel-muted">
      Nenhum paciente cadastrado.
    </p>
    <ol v-else class="dashboard-pacient-list-items" aria-label="Pacientes por tipo">
      <li v-for="pacient in pagination.data" :key="pacient.id">
        <span class="dashboard-pacient-list-type">Tipo {{ tipoLabel(pacient.tipo) }}</span>
        <strong>{{ pacient.name }}</strong>
        <span class="panel-muted">{{ pacient.age }} anos</span>
      </li>
    </ol>
    <PaginationControls
      label="Paginação de pacientes do dashboard"
      :current-page="pagination.current_page"
      :last-page="pagination.last_page"
      :total="pagination.total"
      :disabled="busy"
      @change="$emit('change', $event)"
    />
  </DashboardSection>
</template>
