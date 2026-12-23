<script setup lang="ts">
import type { Pacient } from '../api'
import { tipoLabel } from '../api'
import DashboardSection from './DashboardSection.vue'

defineProps<{ pacients: Pacient[]; total: number }>()
</script>

<template>
  <DashboardSection class="dashboard-pacient-list" title="Pacientes por tipo" wide>
    <p class="dashboard-pacient-list-total" aria-label="Total de pacientes">
      <strong>{{ total }}</strong>
      <span>{{ total === 1 ? 'paciente cadastrado' : 'pacientes cadastrados' }}</span>
    </p>
    <p v-if="pacients.length === 0" class="panel-muted">
      Nenhum paciente cadastrado.
    </p>
    <ol v-else class="dashboard-pacient-list-items" aria-label="Pacientes por tipo">
      <li v-for="pacient in pacients" :key="pacient.id">
        <span class="dashboard-pacient-list-type">Tipo {{ tipoLabel(pacient.tipo) }}</span>
        <strong>{{ pacient.name }}</strong>
        <span class="panel-muted">{{ pacient.age }} anos</span>
      </li>
    </ol>
  </DashboardSection>
</template>
