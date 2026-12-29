<script setup lang="ts">
import type { PacientTipo } from '../../api'

defineProps<{
  types: PacientTipo[]
  idPrefix: string
  evaluatedAtId?: string
  observationId?: string
  includeEmptyOption?: boolean
}>()

const evaluatedAt = defineModel<string>('evaluatedAt', { required: true })
const selections = defineModel<Record<string, string>>('selections', {
  required: true,
})
const observation = defineModel<string>('observation', { required: true })
</script>

<template>
  <div class="panel-field">
    <label :for="evaluatedAtId ?? `${idPrefix}-evaluated-at`">
      Data da avaliação
    </label>
    <input
      :id="evaluatedAtId ?? `${idPrefix}-evaluated-at`"
      v-model="evaluatedAt"
      type="date"
      required
    />
  </div>
  <div v-for="tipo in types" :key="tipo.code" class="panel-field">
    <label :for="`${idPrefix}-tipo-${tipo.code}`">{{ tipo.label }}</label>
    <select
      :id="`${idPrefix}-tipo-${tipo.code}`"
      v-model="selections[tipo.code]"
      required
    >
      <option v-if="includeEmptyOption" value="" disabled>
        Selecione uma opção
      </option>
      <option
        v-for="opcao in tipo.opcoes"
        :key="opcao.code"
        :value="opcao.code"
      >
        {{ opcao.label }}
      </option>
    </select>
  </div>
  <div class="panel-field">
    <label :for="observationId ?? `${idPrefix}-evaluation-observation`">
      Observação da avaliação
    </label>
    <textarea
      :id="observationId ?? `${idPrefix}-evaluation-observation`"
      v-model="observation"
      rows="3"
    ></textarea>
  </div>
</template>
