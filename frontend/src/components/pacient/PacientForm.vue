<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import type {
  Pacient,
  PacientInput,
  PacientTipo,
  PacientTipoAvaliacaoInput,
} from '../../api'
import {
  evaluationPayload,
  selectionsFromRevision,
  today,
} from '../../pacient-utils'
import PacientEvaluationFields from './PacientEvaluationFields.vue'

const props = defineProps<{
  pacient: Pacient | null
  types: PacientTipo[]
  busy: boolean
  paginationBusy?: boolean
  typesLoading: boolean
  typesError: string
}>()

const emit = defineEmits<{
  cancel: []
  invalidEvaluation: []
  submit: [input: PacientInput, evaluation: PacientTipoAvaliacaoInput | null]
}>()

const title = ref<HTMLElement | null>(null)
const name = ref(props.pacient?.name ?? '')
const age = ref<number | null>(props.pacient?.age ?? null)
const observation = ref(props.pacient?.observation ?? '')
const evaluatedAt = ref(today())
const evaluationObservation = ref('')
const selections = ref<Record<string, string>>(
  selectionsFromRevision(props.types, null),
)

watch(
  () => props.types,
  (types) => {
    selections.value = {
      ...selectionsFromRevision(types, null),
      ...selections.value,
    }
  },
  { deep: true },
)

function submit() {
  const creating = props.pacient === null
  if (creating && props.types.some((tipo) => !selections.value[tipo.code])) {
    emit('invalidEvaluation')
    return
  }

  emit(
    'submit',
    {
      name: name.value,
      age: Number(age.value),
      observation: observation.value.trim() === '' ? null : observation.value,
    },
    creating
      ? evaluationPayload(
          props.types,
          evaluatedAt.value,
          evaluationObservation.value,
          selections.value,
        )
      : null,
  )
}

onMounted(() => title.value?.focus())
</script>

<template>
  <div class="pacient-manager-editor">
    <form class="panel-form" @submit.prevent="submit">
      <h3 ref="title" tabindex="-1">
        {{ pacient ? 'Editar paciente' : 'Novo paciente' }}
      </h3>
      <div class="panel-field">
        <label for="pacient-name">Nome</label>
        <input id="pacient-name" v-model="name" maxlength="255" required />
      </div>
      <div class="panel-field">
        <label for="pacient-age">Idade</label>
        <input
          id="pacient-age"
          v-model.number="age"
          type="number"
          min="0"
          max="150"
          required
        />
      </div>
      <div v-if="!pacient" class="pacient-initial-evaluation">
        <h4>Avaliação inicial</h4>
        <PacientEvaluationFields
          v-model:evaluated-at="evaluatedAt"
          v-model:selections="selections"
          v-model:observation="evaluationObservation"
          :types="types"
          id-prefix="pacient"
          evaluated-at-id="pacient-evaluated-at"
          observation-id="pacient-initial-evaluation-observation"
          include-empty-option
        />
      </div>
      <div class="panel-field">
        <label for="pacient-observation">Observação geral</label>
        <textarea
          id="pacient-observation"
          v-model="observation"
          rows="3"
        ></textarea>
      </div>
      <p v-if="typesError" class="panel-notice" role="alert">
        {{ typesError }}
      </p>
      <div class="panel-actions">
        <button
          type="submit"
          :disabled="
            busy || paginationBusy || typesLoading || typesError !== ''
          "
        >
          {{ pacient ? 'Salvar' : 'Cadastrar' }}
        </button>
        <button
          type="button"
          class="panel-secondary"
          :disabled="busy"
          @click="emit('cancel')"
        >
          Cancelar
        </button>
      </div>
    </form>
  </div>
</template>
