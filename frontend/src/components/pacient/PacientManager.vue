<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue'
import type {
  CreatePacientInput,
  Pacient,
  PacientInput,
  PacientTipo,
  PacientTipoAvaliacaoInput,
} from '../../api'
import {
  createPacient,
  deletePacient,
  fetchPacient,
  fetchPacientTypes,
  updatePacient,
} from '../../pacient-actions'
import PacientDetails from './PacientDetails.vue'
import PacientEvaluations from './PacientEvaluations.vue'
import PacientForm from './PacientForm.vue'
import PacientList from './PacientList.vue'

const props = defineProps<{ token: string }>()

type PacientView = 'list' | 'create' | 'central' | 'edit' | 'evaluations'

const view = ref<PacientView>('list')
const selectedPacient = ref<Pacient | null>(null)
const typeDefinitions = ref<PacientTipo[]>([])
const typesError = ref('')
const typesLoading = ref(true)
const busy = ref(false)
const listBusy = ref(false)
const error = ref('')
const pacientRefreshError = ref('')
const pacientRefreshBusy = ref(false)
const listNeedsRefresh = ref(false)
const evaluationInitialMode = ref<'new' | 'history'>('history')
const evaluationSession = ref(0)
const pacientList = ref<InstanceType<typeof PacientList> | null>(null)
const pacientDetails = ref<InstanceType<typeof PacientDetails> | null>(null)

async function loadTypeDefinitions() {
  typesLoading.value = true
  typesError.value = ''
  try {
    typeDefinitions.value = await fetchPacientTypes()
  } catch (cause) {
    typesError.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar os tipos.'
  } finally {
    typesLoading.value = false
  }
}

function openPacient(pacient: Pacient) {
  error.value = ''
  pacientRefreshError.value = ''
  selectedPacient.value = pacient
  view.value = 'central'
}

async function showList() {
  error.value = ''
  selectedPacient.value = null
  view.value = 'list'
  if (listNeedsRefresh.value) {
    listNeedsRefresh.value = false
    await pacientList.value?.refresh()
  }
}

function startCreate() {
  error.value = ''
  selectedPacient.value = null
  view.value = 'create'
}

function startEdit() {
  error.value = ''
  view.value = 'edit'
}

function cancelForm() {
  error.value = ''
  view.value = selectedPacient.value ? 'central' : 'list'
}

async function savePatient(
  input: PacientInput,
  evaluation: PacientTipoAvaliacaoInput | null,
) {
  error.value = ''
  busy.value = true
  try {
    let saved: Pacient
    if (view.value === 'edit' && selectedPacient.value) {
      saved = await updatePacient(selectedPacient.value.id, props.token, input)
    } else {
      if (!evaluation) {
        error.value = 'Selecione uma opção em todas as categorias.'
        return
      }
      const createInput: CreatePacientInput = {
        ...input,
        avaliacao: evaluation,
      }
      saved = await createPacient(props.token, createInput)
    }

    selectedPacient.value = saved
    pacientRefreshError.value = ''
    listNeedsRefresh.value = true
    view.value = 'central'
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Erro inesperado.'
  } finally {
    busy.value = false
  }
}

async function removeSelected(pacient: Pacient) {
  busy.value = true
  error.value = ''
  try {
    await deletePacient(pacient.id, props.token)
    selectedPacient.value = null
    view.value = 'list'
    listNeedsRefresh.value = false
    await pacientList.value?.refresh()
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Erro inesperado.'
  } finally {
    busy.value = false
  }
}

async function refreshPacient() {
  const pacient = selectedPacient.value
  if (!pacient) return

  pacientRefreshBusy.value = true
  pacientRefreshError.value = ''
  try {
    const updated = await fetchPacient(pacient.id)
    if (selectedPacient.value?.id === pacient.id) {
      selectedPacient.value = updated
    }
  } catch (cause) {
    if (selectedPacient.value?.id === pacient.id) {
      pacientRefreshError.value =
        cause instanceof Error
          ? cause.message
          : 'Não foi possível atualizar o paciente.'
    }
  } finally {
    pacientRefreshBusy.value = false
  }
}

function openEvaluations(mode: 'new' | 'history') {
  evaluationInitialMode.value = mode
  evaluationSession.value += 1
  error.value = ''
  view.value = 'evaluations'
}

async function handleEvaluationSaved(returnToPacient: boolean) {
  listNeedsRefresh.value = true
  if (returnToPacient) view.value = 'central'
  await refreshPacient()
}

watch(view, async () => {
  await nextTick()
  if (view.value === 'list') pacientList.value?.focusTitle()
  if (view.value === 'central') pacientDetails.value?.focusTitle()
})

onMounted(loadTypeDefinitions)
</script>

<template>
  <section class="panel pacient-manager" aria-labelledby="pacients-title">
    <div class="pacient-manager-heading">
      <button
        v-if="view === 'central' || view === 'evaluations'"
        type="button"
        class="panel-secondary pacient-manager-icon-button"
        :aria-label="
          view === 'central' ? 'Voltar à lista' : 'Voltar ao paciente'
        "
        :title="view === 'central' ? 'Voltar à lista' : 'Voltar ao paciente'"
        :disabled="busy || pacientRefreshBusy"
        @click="view === 'central' ? showList() : (view = 'central')"
      >
        <svg aria-hidden="true" viewBox="0 0 24 24">
          <path
            d="M19 12H5m7-7-7 7 7 7"
            fill="none"
            stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
          />
        </svg>
      </button>
      <h2 id="pacients-title">Pacientes</h2>
      <button
        v-if="view === 'list'"
        type="button"
        class="pacient-manager-create"
        :disabled="busy || listBusy"
        @click="startCreate"
      >
        Novo paciente
      </button>
    </div>
    <p v-if="error" class="panel-notice" role="alert">{{ error }}</p>

    <div class="pacient-manager-layout">
      <PacientList
        ref="pacientList"
        v-show="view === 'list'"
        :token="token"
        :types="typeDefinitions"
        :types-error="typesError"
        @open="openPacient"
        @busy-change="listBusy = $event"
      />
      <PacientDetails
        v-if="view === 'central' && selectedPacient"
        ref="pacientDetails"
        :pacient="selectedPacient"
        :busy="busy"
        :refresh-busy="pacientRefreshBusy"
        :refresh-error="pacientRefreshError"
        :types-loading="typesLoading"
        :types-error="typesError"
        @edit="startEdit"
        @new-evaluation="openEvaluations('new')"
        @history="openEvaluations('history')"
        @remove="removeSelected"
      />
      <PacientForm
        v-if="view === 'create' || view === 'edit'"
        :key="view"
        :pacient="view === 'edit' ? selectedPacient : null"
        :types="typeDefinitions"
        :busy="busy"
        :types-loading="typesLoading"
        :types-error="typesError"
        @cancel="cancelForm"
        @invalid-evaluation="
          error = 'Selecione uma opção em todas as categorias.'
        "
        @submit="savePatient"
      />
      <PacientEvaluations
        v-if="view === 'evaluations' && selectedPacient"
        :key="evaluationSession"
        :token="token"
        :pacient="selectedPacient"
        :types="typeDefinitions"
        :types-loading="typesLoading"
        :types-error="typesError"
        :refresh-busy="pacientRefreshBusy"
        :refresh-error="pacientRefreshError"
        :initial-mode="evaluationInitialMode"
        @close="view = 'central'"
        @saved="handleEvaluationSaved"
      />
      <div
        v-if="
          (view === 'central' || view === 'evaluations') &&
          pacientRefreshError
        "
        class="panel-notice"
        role="alert"
      >
        Avaliação salva, mas não foi possível atualizar os dados do paciente.
        {{ pacientRefreshError }}
        <button
          type="button"
          class="panel-secondary"
          :disabled="pacientRefreshBusy"
          @click="refreshPacient"
        >
          Tentar novamente
        </button>
      </div>
    </div>
  </section>
</template>
