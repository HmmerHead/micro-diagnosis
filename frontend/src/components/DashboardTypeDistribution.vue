<script setup lang="ts">
import type { TipoRank } from '../api'
import DashboardSection from './DashboardSection.vue'
import DonutChart from './DonutChart.vue'

const props = defineProps<{ ranking: TipoRank[] }>()

const colors: Record<string, string> = {
  um: '#2563eb',
  dois: '#0f9f8f',
  tres: '#d97706',
  quatro: '#b91c72',
}
</script>

<template>
  <DashboardSection
    class="dashboard-type-distribution"
    title="Distribuição por tipo"
    description="Participação de cada tipo no total de pacientes."
  >
    <DonutChart
      :segments="props.ranking.map((item) => ({
        label: `Tipo ${item.label}`,
        value: item.total,
        color: colors[item.tipo],
      }))"
      center-label="pacientes"
      aria-label="Distribuição de pacientes por tipo"
    />
  </DashboardSection>
</template>
