<script setup lang="ts">
import type { PacientTipoAvaliacao } from '../api'
import EvaluationRevision from './EvaluationRevision.vue'

defineProps<{
  evaluations: PacientTipoAvaliacao[]
  expandedId: number | null
  correctionDisabled: boolean
  busy: boolean
}>()

const emit = defineEmits<{
  correct: [evaluation: PacientTipoAvaliacao]
  toggleVersions: [evaluation: PacientTipoAvaliacao]
}>()
</script>

<template>
  <div class="evaluation-history-list">
    <div class="evaluation-history-list-help panel-muted">
      <p id="evaluation-correction-help">
        Corrigir permite registrar uma nova versão desta avaliação com um motivo, preservando as versões anteriores.
      </p>
      <p id="evaluation-versions-help">
        Ver versões mostra o registro inicial e as correções, sem alterar a avaliação.
      </p>
    </div>
    <p v-if="evaluations.length === 0 && !busy" class="panel-muted">
      Nenhuma avaliação encontrada.
    </p>
    <ol class="panel-card-list" aria-label="Histórico de avaliações">
      <li v-for="evaluation in evaluations" :key="evaluation.id" class="evaluation-history-list-item">
        <EvaluationRevision v-if="evaluation.revisao_atual" :revision="evaluation.revisao_atual" current />
        <p v-else class="panel-muted">Versão atual indisponível.</p>
        <div class="panel-actions evaluation-history-list-actions">
          <button
            type="button"
            class="panel-secondary"
            aria-describedby="evaluation-correction-help"
            :disabled="!evaluation.revisao_atual || correctionDisabled || busy"
            @click="emit('correct', evaluation)"
          >
            Corrigir
          </button>
          <button
            type="button"
            class="panel-secondary"
            aria-describedby="evaluation-versions-help"
            :aria-expanded="expandedId === evaluation.id"
            :aria-controls="`evaluation-versions-${evaluation.id}`"
            :disabled="busy"
            @click="emit('toggleVersions', evaluation)"
          >
            {{ expandedId === evaluation.id ? 'Ocultar versões' : 'Ver versões' }}
          </button>
        </div>
        <ol
          :id="`evaluation-versions-${evaluation.id}`"
          v-show="expandedId === evaluation.id"
          class="evaluation-history-list-versions"
          aria-label="Versões da avaliação"
        >
          <li v-for="revision in evaluation.revisoes ?? []" :key="revision.id" class="evaluation-history-list-version">
            <EvaluationRevision :revision="revision" />
          </li>
        </ol>
      </li>
    </ol>
  </div>
</template>

<style src="../styles/evaluation-history-list.css"></style>
