<script setup lang="ts">
import type { TipoRank } from '../api'
import DashboardSection from './DashboardSection.vue'
import DonutChart from './DonutChart.vue'

const props = defineProps<{ ranking: TipoRank[] }>()

const colors = ['#2563eb', '#0f9f8f', '#d97706', '#b91c72', '#7c3aed']
</script>

<template>
  <DashboardSection
    class="dashboard-type-distribution"
    title="Distribuição por tipo"
    description="Participação de cada tipo no total de pacientes."
  >
    <div class="dashboard-type-distributions">
      <section v-for="tipo in props.ranking" :key="tipo.tipo">
        <h3>{{ tipo.label }}</h3>
        <DonutChart
          :segments="tipo.opcoes.map((item, index) => ({
            label: item.label,
            value: item.total,
            color: colors[index % colors.length],
          }))"
          center-label="pacientes"
          :aria-label="`Distribuição de pacientes por ${tipo.label}`"
        />
      </section>
    </div>
  </DashboardSection>
</template>
