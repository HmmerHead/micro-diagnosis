<script setup lang="ts">
import type { TipoRank } from '../api'
import DashboardSection from './DashboardSection.vue'

defineProps<{ ranking: TipoRank[] }>()
</script>

<template>
  <DashboardSection class="dashboard-ranking" title="Ranking por tipo" description="Tipos ordenados pelo número de pacientes.">
    <ol class="dashboard-ranking-list" aria-label="Ranking por tipo">
      <li v-for="item in ranking" :key="item.tipo">
        <span class="dashboard-ranking-position">{{ item.posicao }}º</span>
        <span>Tipo {{ item.label }}</span>
        <strong>{{ item.total }}</strong>
      </li>
    </ol>
  </DashboardSection>
</template>
