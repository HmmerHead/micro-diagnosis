<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue'
import type { Pacient, PacientTipo, PacientTipoAvaliacao } from '../../api'
import {
  correctPacientEvaluation,
  createPacientEvaluation,
  fetchPacientEvaluation,
  fetchPacientEvaluations,
} from '../../pacient-evaluation-actions'
import {
  evaluationPayload,
  selectionsFromRevision,
  today,
} from '../../pacient-utils'
import EvaluationHistoryList from '../EvaluationHistoryList.vue'
import PaginationControls from '../PaginationControls.vue'
import PacientEvaluationFields from './PacientEvaluationFields.vue'

const props = defineProps<{
  token: string
  pacient: Pacient
  types: PacientTipo[]
  typesLoading: boolean
  typesError: string
  refreshBusy: boolean
  refreshError: string
  initialMode: 'new' | 'history'
}>()

const emit = defineEmits<{
  close: []
  saved: [returnToPacient: boolean]
}>()

const mode = ref<'new' | 'correct' | 'history'>(props.initialMode)
const evaluations = ref<PacientTipoAvaliacao[]>([])
const evaluationPage = ref(1)
const evaluationRequestedPage = ref(1)
const evaluationLastPage = ref(1)
const evaluationTotal = ref(0)
const expandedEvaluationId = ref<number | null>(null)
const correctingEvaluationId = ref<number | null>(null)
const correctingRevision = ref<number | null>(null)
const evaluationDate = ref(today())
const evaluationObservation = ref('')
const correctionReason = ref('')
const evaluationSelections = ref<Record<string, string>>(
  selectionsFromRevision(props.types, null),
)
const evaluationBusy = ref(false)
const historyBusy = ref(false)
const error = ref('')
const failedRevision = ref<PacientTipoAvaliacao | null>(null)
const title = ref<HTMLElement | null>(null)

function resetForm() {
  correctingEvaluationId.value = null
  correctingRevision.value = null
  evaluationDate.value = today()
  evaluationObservation.value = ''
  correctionReason.value = ''
  evaluationSelections.value = selectionsFromRevision(props.types, null)
  error.value = ''
}

async function loadEvaluationHistory(page = 1) {
  historyBusy.value = true
  error.value = ''
  evaluationRequestedPage.value = page
  failedRevision.value = null
  try {
    const response = await fetchPacientEvaluations(props.pacient.id, page)
    evaluations.value = response.data
    evaluationPage.value = response.current_page
    evaluationLastPage.value = response.last_page
    evaluationTotal.value = response.total
    expandedEvaluationId.value = null
  } catch (cause) {
    error.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar as avaliações.'
  } finally {
    historyBusy.value = false
  }
}

function startNewEvaluation() {
  mode.value = 'new'
  resetForm()
  evaluationSelections.value = selectionsFromRevision(
    props.types,
    props.pacient.tipo_avaliacao_atual?.revisao_atual,
  )
}

function startCorrection(evaluation: PacientTipoAvaliacao) {
  const revision = evaluation.revisao_atual
  if (!revision) return

  mode.value = 'correct'
  resetForm()
  correctingEvaluationId.value = evaluation.id
  correctingRevision.value = revision.revision
  evaluationDate.value = revision.evaluated_at
  evaluationObservation.value = revision.observation ?? ''
  evaluationSelections.value = selectionsFromRevision(props.types, revision)
}

function cancelEvaluation() {
  if (mode.value === 'correct') {
    mode.value = 'history'
    resetForm()
    return
  }
  emit('close')
}

async function toggleEvaluationRevisions(evaluation: PacientTipoAvaliacao) {
  if (expandedEvaluationId.value === evaluation.id) {
    expandedEvaluationId.value = null
    return
  }

  error.value = ''
  failedRevision.value = null
  historyBusy.value = true
  try {
    const detail = await fetchPacientEvaluation(props.pacient.id, evaluation.id)
    evaluations.value = evaluations.value.map((item) =>
      item.id === detail.id ? detail : item,
    )
    expandedEvaluationId.value = evaluation.id
  } catch (cause) {
    failedRevision.value = evaluation
    error.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar as versões.'
  } finally {
    historyBusy.value = false
  }
}

async function retry() {
  if (failedRevision.value) {
    await toggleEvaluationRevisions(failedRevision.value)
    return
  }
  await loadEvaluationHistory(evaluationRequestedPage.value)
}

async function saveEvaluation() {
  evaluationBusy.value = true
  error.value = ''
  try {
    const input = evaluationPayload(
      props.types,
      evaluationDate.value,
      evaluationObservation.value,
      evaluationSelections.value,
    )
    const correcting = mode.value === 'correct' && correctingEvaluationId.value

    if (correcting) {
      await correctPacientEvaluation(
        props.pacient.id,
        correcting,
        props.token,
        {
          ...input,
          correction_reason: correctionReason.value,
          expected_revision: correctingRevision.value ?? undefined,
        },
      )
    } else {
      await createPacientEvaluation(props.pacient.id, props.token, input)
    }

    if (correcting) {
      mode.value = 'history'
      resetForm()
      await loadEvaluationHistory(evaluationPage.value)
      emit('saved', false)
    } else {
      emit('saved', true)
    }
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Erro inesperado.'
  } finally {
    evaluationBusy.value = false
  }
}

watch(mode, async () => {
  await nextTick()
  title.value?.focus()
})

onMounted(async () => {
  if (props.initialMode === 'history') {
    await loadEvaluationHistory(1)
  } else {
    startNewEvaluation()
  }
  await nextTick()
  title.value?.focus()
})
</script>

<template>
  <section
    v-if="mode === 'history'"
    class="panel-card pacient-evaluation-panel"
    aria-labelledby="pacient-evaluations-title"
  >
    <h3
      id="pacient-evaluations-title"
      ref="title"
      tabindex="-1"
    >
      Avaliações de {{ pacient.name }}
    </h3>
    <div class="panel-actions pacient-evaluation-actions">
      <button
        type="button"
        class="panel-secondary"
        :disabled="
          historyBusy ||
          typesLoading ||
          !!typesError ||
          !!refreshError ||
          refreshBusy
        "
        @click="startNewEvaluation"
      >
        Nova avaliação
      </button>
    </div>

    <p v-if="historyBusy" class="panel-muted" role="status">
      Carregando avaliações...
    </p>
    <EvaluationHistoryList
      v-if="!historyBusy || evaluations.length > 0"
      :evaluations="evaluations"
      :expanded-id="expandedEvaluationId"
      :correction-disabled="
        typesLoading || !!typesError || !!error || refreshBusy
      "
      :busy="historyBusy"
      @correct="startCorrection"
      @toggle-versions="toggleEvaluationRevisions"
    />
    <PaginationControls
      label="Paginação de avaliações"
      :current-page="evaluationPage"
      :last-page="evaluationLastPage"
      :total="evaluationTotal"
      :disabled="historyBusy"
      @change="loadEvaluationHistory"
    />
    <p v-if="typesError" class="panel-notice" role="alert">{{ typesError }}</p>
    <p v-if="error" class="panel-notice" role="alert">
      {{ error }}
      <button
        type="button"
        class="panel-secondary"
        :disabled="historyBusy"
        @click="retry"
      >
        Tentar novamente
      </button>
    </p>
  </section>

  <section
    v-else
    class="panel-card pacient-evaluation-panel"
  >
    <form class="panel-form" @submit.prevent="saveEvaluation">
      <h3 ref="title" tabindex="-1">
        {{ mode === 'new' ? 'Nova avaliação' : 'Corrigir avaliação' }} de
        {{ pacient.name }}
      </h3>
      <PacientEvaluationFields
        v-model:evaluated-at="evaluationDate"
        v-model:selections="evaluationSelections"
        v-model:observation="evaluationObservation"
        :types="types"
        id-prefix="evaluation"
        evaluated-at-id="evaluation-date"
        observation-id="evaluation-observation"
      />
      <div v-if="mode === 'correct'" class="panel-field">
        <label for="correction-reason">Motivo da correção</label>
        <textarea
          id="correction-reason"
          v-model="correctionReason"
          rows="2"
          required
        ></textarea>
      </div>
      <div class="panel-actions">
        <button type="submit" :disabled="evaluationBusy">
          {{
            mode === 'new'
              ? 'Registrar avaliação'
              : 'Registrar correção'
          }}
        </button>
        <button
          type="button"
          class="panel-secondary"
          :disabled="evaluationBusy"
          @click="cancelEvaluation"
        >
          Cancelar
        </button>
      </div>
    </form>
    <p v-if="error" class="panel-notice" role="alert">{{ error }}</p>
  </section>
</template>
