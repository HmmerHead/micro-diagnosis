<script setup lang="ts">
import type { TipoRank } from '../api'
import DashboardSection from './DashboardSection.vue'

defineProps<{ ranking: TipoRank[] }>()
</script>

<template>
  <DashboardSection class="dashboard-ranking" title="Ranking por tipo" description="Tipos ordenados pelo número de pacientes.">
    <div aria-label="Ranking por tipo">
      <section v-for="tipo in ranking" :key="tipo.tipo" class="dashboard-ranking-group">
        <h3>{{ tipo.label }}</h3>
        <ol class="dashboard-ranking-list">
          <li v-for="item in tipo.opcoes" :key="item.opcao">
            <span class="dashboard-ranking-position">{{ item.posicao }}º</span>
            <span>{{ item.label }}</span>
            <strong>{{ item.total }}</strong>
          </li>
        </ol>
      </section>
    </div>
  </DashboardSection>
</template>
