<script setup lang="ts">
import type { Pacient, Paginated } from '../api'
import { tipoLabel } from '../api'
import type { PacientListFilters } from '../pacient-filters'
import { PACIENT_FILTER_FIELDS } from '../pacient-filters'
import PaginationControls from './PaginationControls.vue'
import DashboardSection from './DashboardSection.vue'
import CollapsibleList from './CollapsibleList.vue'
import ListFilterBar from './ListFilterBar.vue'

defineProps<{
  pagination: Paginated<Pacient>
  total: number
  filters: PacientListFilters
  busy?: boolean
}>()

defineEmits<{
  change: [page: number]
  'update:filters': [filters: PacientListFilters]
  'apply-filters': []
  'clear-filters': []
}>()
</script>

<template>
  <DashboardSection class="dashboard-pacient-list" title="Pacientes por tipo" wide>
    <p class="dashboard-pacient-list-total" aria-label="Total de pacientes">
      <strong>{{ total }}</strong>
      <span>{{ total === 1 ? 'paciente cadastrado' : 'pacientes cadastrados' }}</span>
    </p>
    <CollapsibleList label="pacientes do dashboard">
      <ListFilterBar
        :model-value="filters"
        :fields="PACIENT_FILTER_FIELDS"
        :busy="busy"
        label="Filtrar dashboard"
        @update:model-value="$emit('update:filters', $event)"
        @apply="$emit('apply-filters')"
        @clear="$emit('clear-filters')"
      />
      <p v-if="pagination.data.length === 0" class="panel-muted">
        Nenhum paciente encontrado.
      </p>
      <ol
        v-else
        class="panel-card-list dashboard-pacient-list-items"
        aria-label="Pacientes por tipo"
      >
        <li
          v-for="pacient in pagination.data"
          :key="pacient.id"
          class="panel-item-card"
        >
          <div class="panel-item-content">
            <span class="panel-item-avatar" aria-hidden="true">
              {{ pacient.name.charAt(0).toUpperCase() }}
            </span>
            <div class="panel-item-main">
              <div class="panel-item-title">
                <strong>{{ pacient.name }}</strong>
              </div>
              <div class="panel-item-metadata">
                <span>{{ pacient.age }} anos</span>
                <span>Tipo {{ tipoLabel(pacient.tipo) }}</span>
              </div>
              <p
                v-if="pacient.observation"
                class="panel-muted panel-item-description"
              >
                {{ pacient.observation }}
              </p>
            </div>
          </div>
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
    </CollapsibleList>
  </DashboardSection>
</template>
