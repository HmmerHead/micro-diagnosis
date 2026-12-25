<script setup lang="ts">
import type { PacientTipoAvaliacaoRevision } from '../api'

defineProps<{
  revision: PacientTipoAvaliacaoRevision
  current?: boolean
}>()
</script>

<template>
  <div class="evaluation-revision">
    <strong>
      {{ current ? 'Versão atual' : 'Versão' }} {{ revision.revision }}
      <span v-if="current && revision.revision > 1">— corrigida</span>
    </strong>
    <p class="evaluation-revision-date">Data da avaliação: {{ revision.evaluated_at }}</p>
    <div class="panel-item-metadata">
      <span v-for="selection in revision.tipos" :key="selection.tipo.code">
        {{ selection.tipo.label }}: {{ selection.opcao.label }}
      </span>
    </div>
    <p v-if="revision.observation" class="panel-muted">
      Observação: {{ revision.observation }}
    </p>
    <p v-if="revision.correction_reason" class="panel-muted">
      Motivo da correção: {{ revision.correction_reason }}
    </p>
  </div>
</template>
