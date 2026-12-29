<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import {
  apiRequest,
  type CreatePacientInput,
  type Pacient,
  type PacientInput,
  type PacientTipo,
  type PacientTipoAvaliacao,
  type PacientTipoAvaliacaoInput,
  type PacientTipoAvaliacaoRevision,
  type Paginated,
} from '../api'
import PaginationFeedback from './PaginationFeedback.vue'
import PaginationControls from './PaginationControls.vue'
import ListFilterBar from './ListFilterBar.vue'
import CollapsibleList from './CollapsibleList.vue'
import EvaluationHistoryList from './EvaluationHistoryList.vue'
import { useListQuery } from '../composables/useListQuery'
import { emptyPacientFilters, pacientFilterFields } from '../pacient-filters'

const props = defineProps<{ token: string }>()

type PacientView =
  'list' | 'create' | 'central' | 'edit' | 'evaluation' | 'history'

const view = ref<PacientView>('list')
const screenTitle = ref<HTMLElement | null>(null)
const selectedPacient = ref<Pacient | null>(null)
const pacientRefreshError = ref('')
const pacientRefreshBusy = ref(false)
const listNeedsRefresh = ref(false)
const pagination = ref<Paginated<Pacient>>({
  data: [],
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
})
const editingId = ref<number | null>(null)
const name = ref('')
const age = ref<number | null>(null)
const observation = ref('')
const busy = ref(false)
const error = ref('')
const loaded = ref(false)
const paginationBusy = ref(false)
const paginationError = ref('')
const typeDefinitions = ref<PacientTipo[]>([])
const typesError = ref('')
const typesLoading = ref(true)
const initialEvaluatedAt = ref(today())
const initialEvaluationObservation = ref('')
const initialSelections = ref<Record<string, string>>({})
const filterFields = computed(() => pacientFilterFields(typeDefinitions.value))
const evaluationPacient = ref<Pacient | null>(null)
const evaluations = ref<PacientTipoAvaliacao[]>([])
const evaluationPage = ref(1)
const evaluationRequestedPage = ref(1)
const evaluationLastPage = ref(1)
const evaluationTotal = ref(0)
const expandedEvaluationId = ref<number | null>(null)
const evaluationMode = ref<'new' | 'correct' | null>(null)
const correctingEvaluationId = ref<number | null>(null)
const correctingRevision = ref<number | null>(null)
const evaluationDate = ref(today())
const evaluationObservation = ref('')
const correctionReason = ref('')
const evaluationSelections = ref<Record<string, string>>({})
const evaluationBusy = ref(false)
const evaluationHistoryBusy = ref(false)
const evaluationError = ref('')
const failedRevision = ref<PacientTipoAvaliacao | null>(null)
const {
  filters,
  requestedPage,
  hasActiveFilters,
  setFilters,
  setRequestedPage,
  applyFilters,
  clearFilters,
  buildPath,
} = useListQuery(emptyPacientFilters())
const pendingDeletion = ref<Pacient | null>(null)
const deletionTrigger = ref<HTMLButtonElement | null>(null)
const deletionCancelButton = ref<
  HTMLButtonElement[] | HTMLButtonElement | null
>(null)

function today(): string {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function selectionsFromRevision(
  revision: PacientTipoAvaliacaoRevision | null | undefined,
): Record<string, string> {
  if (revision) {
    return Object.fromEntries(
      revision.tipos.map((selection) => [
        selection.tipo.code,
        selection.opcao.code,
      ]),
    )
  }

  return Object.fromEntries(
    typeDefinitions.value.map((tipo) => [
      tipo.code,
      '',
    ]),
  )
}

function resetInitialEvaluation() {
  initialEvaluatedAt.value = today()
  initialEvaluationObservation.value = ''
  initialSelections.value = selectionsFromRevision(null)
}

function resetForm() {
  editingId.value = null
  name.value = ''
  age.value = null
  observation.value = ''
  resetInitialEvaluation()
}

function resetEvaluationPanel() {
  evaluationPacient.value = null
  evaluations.value = []
  evaluationMode.value = null
  correctingEvaluationId.value = null
  correctingRevision.value = null
  evaluationPage.value = 1
  evaluationRequestedPage.value = 1
  evaluationLastPage.value = 1
  evaluationTotal.value = 0
  expandedEvaluationId.value = null
  correctionReason.value = ''
  evaluationError.value = ''
  failedRevision.value = null
}

async function run(action: () => Promise<void>) {
  busy.value = true
  error.value = ''
  try {
    await action()
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Erro inesperado.'
  } finally {
    busy.value = false
  }
}

async function fetchPage(page: number) {
  setRequestedPage(page)
  const path = buildPath('/pacients', page)
  const next = await apiRequest<Paginated<Pacient>>(path)
  if (next.data.length === 0 && next.current_page > next.last_page) {
    setRequestedPage(next.last_page)
    const fallbackPath = buildPath('/pacients')
    pagination.value = await apiRequest<Paginated<Pacient>>(fallbackPath)
    return
  }
  pagination.value = next
}

async function loadPage(page = pagination.value.current_page) {
  paginationBusy.value = true
  paginationError.value = ''
  try {
    await fetchPage(page)
    loaded.value = true
  } catch (cause) {
    paginationError.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar os pacientes.'
  } finally {
    paginationBusy.value = false
  }
}

async function loadTypeDefinitions() {
  typesLoading.value = true
  typesError.value = ''
  try {
    typeDefinitions.value = await apiRequest<PacientTipo[]>('/pacient-tipos')
    resetInitialEvaluation()
  } catch (cause) {
    typesError.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar os tipos.'
  } finally {
    typesLoading.value = false
  }
}

async function applyListingFilters() {
  applyFilters()
  await loadPage(1)
}

async function clearListingFilters() {
  clearFilters()
  await loadPage(1)
}

function openPacient(pacient: Pacient) {
  resetEvaluationPanel()
  pendingDeletion.value = null
  error.value = ''
  selectedPacient.value = pacient
  pacientRefreshError.value = ''
  view.value = 'central'
}

async function showList() {
  pendingDeletion.value = null
  error.value = ''
  selectedPacient.value = null
  resetForm()
  resetEvaluationPanel()
  view.value = 'list'
  if (listNeedsRefresh.value) {
    listNeedsRefresh.value = false
    await loadPage()
  }
}

function startCreate() {
  resetForm()
  pendingDeletion.value = null
  error.value = ''
  view.value = 'create'
}

function cancelEdit() {
  error.value = ''
  resetForm()
  view.value = 'central'
}

function edit(pacient: Pacient) {
  error.value = ''
  editingId.value = pacient.id
  name.value = pacient.name
  age.value = pacient.age
  observation.value = pacient.observation ?? ''
  view.value = 'edit'
}

async function refreshPacient() {
  const pacient = selectedPacient.value
  if (!pacient) return
  pacientRefreshBusy.value = true
  pacientRefreshError.value = ''
  try {
    const updated = await apiRequest<Pacient>(`/pacients/${pacient.id}`)
    if (selectedPacient.value?.id === pacient.id) {
      selectedPacient.value = updated
      evaluationPacient.value = updated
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

function evaluationPayload(
  evaluatedAt: string,
  observationValue: string,
  selections: Record<string, string>,
): PacientTipoAvaliacaoInput {
  return {
    evaluated_at: evaluatedAt,
    observation:
      observationValue.trim() === '' ? null : observationValue.trim(),
    tipos: typeDefinitions.value.map((tipo) => ({
      tipo: tipo.code,
      opcao: selections[tipo.code],
    })),
  }
}

const save = () => {
  if (
    editingId.value === null &&
    typeDefinitions.value.some((tipo) => !initialSelections.value[tipo.code])
  ) {
    error.value = 'Selecione uma opção em todas as categorias.'
    return
  }

  run(async () => {
    const general: PacientInput = {
      name: name.value,
      age: Number(age.value),
      observation: observation.value.trim() === '' ? null : observation.value,
    }
    const editing = editingId.value !== null
    const body: PacientInput | CreatePacientInput = editing
      ? general
      : {
          ...general,
          avaliacao: evaluationPayload(
            initialEvaluatedAt.value,
            initialEvaluationObservation.value,
            initialSelections.value,
          ),
        }

    const saved = await apiRequest<Pacient>(
      editing ? `/pacients/${editingId.value}` : '/pacients',
      { method: editing ? 'PATCH' : 'POST', token: props.token, body },
    )
    resetForm()
    listNeedsRefresh.value = true
    selectedPacient.value = saved
    pacientRefreshError.value = ''
    view.value = 'central'
  })
}

async function loadEvaluationHistory(pacient: Pacient, page = 1) {
  evaluationHistoryBusy.value = true
  evaluationError.value = ''
  evaluationRequestedPage.value = page
  failedRevision.value = null
  try {
    const response = await apiRequest<Paginated<PacientTipoAvaliacao>>(
      `/pacients/${pacient.id}/tipo-avaliacoes${page > 1 ? `?page=${page}` : ''}`,
    )
    evaluations.value = response.data
    evaluationPage.value = response.current_page
    evaluationLastPage.value = response.last_page
    evaluationTotal.value = response.total
    expandedEvaluationId.value = null
  } catch (cause) {
    evaluationError.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar as avaliações.'
  } finally {
    evaluationHistoryBusy.value = false
  }
}

async function openEvaluationHistory(pacient: Pacient) {
  evaluationPacient.value = pacient
  evaluationMode.value = null
  correctingEvaluationId.value = null
  view.value = 'history'
  await loadEvaluationHistory(pacient, 1)
}

function startNewEvaluation(pacient: Pacient) {
  evaluationPacient.value = pacient
  evaluationMode.value = 'new'
  correctingEvaluationId.value = null
  correctingRevision.value = null
  evaluationDate.value = today()
  evaluationObservation.value = ''
  correctionReason.value = ''
  evaluationSelections.value = selectionsFromRevision(
    pacient.tipo_avaliacao_atual?.revisao_atual,
  )
  evaluationError.value = ''
  view.value = 'evaluation'
}

function startCorrection(avaliacao: PacientTipoAvaliacao) {
  const revision = avaliacao.revisao_atual
  if (!revision) return

  evaluationMode.value = 'correct'
  correctingEvaluationId.value = avaliacao.id
  correctingRevision.value = revision.revision
  evaluationDate.value = revision.evaluated_at
  evaluationObservation.value = revision.observation ?? ''
  correctionReason.value = ''
  evaluationSelections.value = selectionsFromRevision(revision)
  evaluationError.value = ''
  view.value = 'evaluation'
}

function cancelEvaluation() {
  view.value = evaluationMode.value === 'correct' ? 'history' : 'central'
  evaluationMode.value = null
  correctingEvaluationId.value = null
  correctingRevision.value = null
  evaluationError.value = ''
}

async function toggleEvaluationRevisions(avaliacao: PacientTipoAvaliacao) {
  const pacient = evaluationPacient.value
  if (!pacient) return

  if (expandedEvaluationId.value === avaliacao.id) {
    expandedEvaluationId.value = null
    return
  }

  evaluationError.value = ''
  failedRevision.value = null
  evaluationHistoryBusy.value = true
  try {
    const detail = await apiRequest<PacientTipoAvaliacao>(
      `/pacients/${pacient.id}/tipo-avaliacoes/${avaliacao.id}`,
    )
    evaluations.value = evaluations.value.map((item) =>
      item.id === detail.id ? detail : item,
    )
    expandedEvaluationId.value = avaliacao.id
  } catch (cause) {
    failedRevision.value = avaliacao
    evaluationError.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar as versões.'
  } finally {
    evaluationHistoryBusy.value = false
  }
}

async function retryEvaluationHistory() {
  if (failedRevision.value) {
    await toggleEvaluationRevisions(failedRevision.value)
  } else if (evaluationPacient.value) {
    await loadEvaluationHistory(
      evaluationPacient.value,
      evaluationRequestedPage.value,
    )
  }
}

const saveEvaluation = () =>
  run(async () => {
    const pacient = evaluationPacient.value
    if (!pacient || !evaluationMode.value) return

    evaluationBusy.value = true
    evaluationError.value = ''
    try {
      const body: PacientTipoAvaliacaoInput & {
        correction_reason?: string
        expected_revision?: number
      } = evaluationPayload(
        evaluationDate.value,
        evaluationObservation.value,
        evaluationSelections.value,
      )
      const correcting =
        evaluationMode.value === 'correct' && correctingEvaluationId.value
      if (correcting) {
        body.correction_reason = correctionReason.value
        body.expected_revision = correctingRevision.value ?? undefined
      }

      const path = correcting
        ? `/pacients/${pacient.id}/tipo-avaliacoes/${correctingEvaluationId.value}/correcoes`
        : `/pacients/${pacient.id}/tipo-avaliacoes`
      await apiRequest<PacientTipoAvaliacao>(path, {
        method: 'POST',
        token: props.token,
        body,
      })

      const returnToHistory = evaluationMode.value === 'correct'
      evaluationMode.value = null
      correctingEvaluationId.value = null
      correctingRevision.value = null
      listNeedsRefresh.value = true
      view.value = returnToHistory ? 'history' : 'central'
      await Promise.all([
        refreshPacient(),
        ...(returnToHistory
          ? [loadEvaluationHistory(pacient, evaluationPage.value)]
          : []),
      ])
    } catch (cause) {
      evaluationError.value =
        cause instanceof Error ? cause.message : 'Erro inesperado.'
    } finally {
      evaluationBusy.value = false
    }
  })

async function requestRemoval(pacient: Pacient, event: MouseEvent) {
  deletionTrigger.value = event.currentTarget as HTMLButtonElement
  pendingDeletion.value = pacient
  await nextTick()
  const cancelButton = Array.isArray(deletionCancelButton.value)
    ? deletionCancelButton.value[0]
    : deletionCancelButton.value
  cancelButton?.focus()
}

async function cancelRemoval() {
  pendingDeletion.value = null
  await nextTick()
  deletionTrigger.value?.focus()
  deletionTrigger.value = null
}

const remove = (pacient: Pacient) =>
  run(async () => {
    await apiRequest<void>(`/pacients/${pacient.id}`, {
      method: 'DELETE',
      token: props.token,
    })
    pendingDeletion.value = null
    deletionTrigger.value = null
    listNeedsRefresh.value = true
    if (view.value === 'central') {
      await showList()
    } else {
      listNeedsRefresh.value = false
      await loadPage()
    }
  })

onMounted(async () => {
  await Promise.all([loadTypeDefinitions(), loadPage(1)])
})

watch(view, async () => {
  await nextTick()
  screenTitle.value?.focus()
})
</script>

<template>
  <section class="panel pacient-manager" aria-labelledby="pacients-title">
    <div class="pacient-manager-heading">
      <button
        v-if="view === 'central' || view === 'history'"
        type="button"
        class="panel-secondary pacient-manager-icon-button"
        :aria-label="view === 'central' ? 'Voltar à lista' : 'Voltar ao paciente'"
        :title="view === 'central' ? 'Voltar à lista' : 'Voltar ao paciente'"
        :disabled="busy || pacientRefreshBusy || evaluationHistoryBusy || !!pendingDeletion"
        @click="view === 'central' ? showList() : (view = 'central')"
      >
        <svg aria-hidden="true" viewBox="0 0 24 24">
          <path d="M19 12H5m7-7-7 7 7 7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
        </svg>
      </button>
      <h2 id="pacients-title">Pacientes</h2>
      <button
        v-if="view === 'list'"
        type="button"
        class="pacient-manager-create"
        :disabled="busy"
        @click="startCreate"
      >
        Novo paciente
      </button>
    </div>
    <p v-if="error" class="panel-notice" role="alert">{{ error }}</p>

    <div class="pacient-manager-layout">
      <section v-if="view === 'list'" class="pacient-manager-list" aria-labelledby="pacients-title" aria-describedby="pacients-list-title">
        <p id="pacients-list-title" ref="screenTitle" class="panel-muted pacient-manager-description" tabindex="-1">Consulte e filtre pacientes cadastrados, acesse seus dados ou cadastre um novo paciente.</p>
        <p v-if="typesError" class="panel-notice" role="alert">{{ typesError }}</p>

        <CollapsibleList label="pacientes cadastrados">
          <template #filter>
            <ListFilterBar
              :model-value="filters"
              :fields="filterFields"
              :busy="busy || paginationBusy"
              label="Filtrar pacientes"
              @update:model-value="setFilters"
              @apply="applyListingFilters"
              @clear="clearListingFilters"
            />
          </template>
          <div class="pacient-manager-results" :class="{ 'pacient-manager-results-loading': paginationBusy }">
            <PaginationFeedback
              :loading="paginationBusy"
              :error="paginationError"
              :initial="!loaded"
              @retry="loadPage(requestedPage)"
            />
            <div class="pacient-manager-results-content" :aria-busy="paginationBusy">
              <p
                v-if="loaded && pagination.data.length === 0"
                class="panel-muted"
              >
                {{
                  hasActiveFilters
                    ? 'Nenhum paciente encontrado para os filtros informados.'
                    : 'Nenhum paciente cadastrado.'
                }}
              </p>
              <ul v-else class="panel-card-list" aria-label="Lista de pacientes">
                <li
                  v-for="pacient in pagination.data"
                  :key="pacient.id"
                  class="panel-item-card"
                >
                  <div class="panel-item-content">
                    <span class="panel-item-avatar" aria-hidden="true">
                      {{ pacient.name.charAt(0).toUpperCase() }}
                    </span>
                    <div class="panel-item-main">
                      <div class="panel-item-title">
                        <strong>{{ pacient.name }}</strong>
                      </div>
                      <div class="panel-item-metadata">
                        <span>{{ pacient.age }} anos</span>
                        <span
                          v-for="selection in pacient.tipo_avaliacao_atual?.revisao_atual?.tipos ?? []"
                          :key="selection.tipo.code"
                        >
                          {{ selection.tipo.label }}: {{ selection.opcao.label }}
                        </span>
                      </div>
                      <p
                        v-if="pacient.observation"
                        class="panel-muted panel-item-description"
                      >
                        {{ pacient.observation }}
                      </p>
                    </div>
                  </div>
                  <div class="panel-actions panel-item-actions">
                    <button
                      type="button"
                      class="panel-secondary"
                      :disabled="busy || paginationBusy"
                      @click="openPacient(pacient)"
                    >
                      Acessar paciente
                    </button>
                    <button
                      type="button"
                      class="panel-secondary pacient-manager-icon-button"
                      aria-label="Excluir paciente"
                      title="Excluir paciente"
                      :disabled="busy || paginationBusy"
                      @click="requestRemoval(pacient, $event)"
                    >
                      <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M4 7h16M10 4h4m-8 3 1 13h10l1-13M10 11v5m4-5v5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                      </svg>
                    </button>
                  </div>
                  <div
                    v-if="pendingDeletion?.id === pacient.id"
                    class="pacient-delete-confirmation"
                    role="alertdialog"
                    :aria-labelledby="`delete-title-${pacient.id}`"
                    :aria-describedby="`delete-description-${pacient.id}`"
                    @keydown.esc.prevent="cancelRemoval"
                  >
                    <strong :id="`delete-title-${pacient.id}`">Confirmar exclusão</strong>
                    <p :id="`delete-description-${pacient.id}`">
                      Excluir {{ pacient.name }}? Essa ação não pode ser desfeita.
                    </p>
                    <div class="panel-actions">
                      <button
                        ref="deletionCancelButton"
                        type="button"
                        class="panel-secondary"
                        :disabled="busy"
                        @click="cancelRemoval"
                      >
                        Cancelar
                      </button>
                      <button
                        type="button"
                        :disabled="busy || paginationBusy"
                        @click="remove(pacient)"
                      >
                        Excluir paciente
                      </button>
                    </div>
                  </div>
                </li>
              </ul>
              <PaginationControls
                label="Paginação de pacientes"
                :current-page="pagination.current_page"
                :last-page="pagination.last_page"
                :total="pagination.total"
                :disabled="busy || paginationBusy"
                @change="loadPage"
              />
            </div>
          </div>
        </CollapsibleList>
      </section>

      <section v-if="view === 'central' && selectedPacient" class="pacient-manager-editor" aria-labelledby="pacient-central-title">
        <h3 id="pacient-central-title" ref="screenTitle" tabindex="-1">{{ selectedPacient.name }}</h3>
        <p>{{ selectedPacient.age }} anos</p>
        <p v-if="selectedPacient.observation">{{ selectedPacient.observation }}</p>
        <h4>Avaliação atual</h4>
        <div v-if="selectedPacient.tipo_avaliacao_atual?.revisao_atual" class="panel-item-metadata">
          <span>{{ selectedPacient.tipo_avaliacao_atual.revisao_atual.evaluated_at }}</span>
          <span v-for="selection in selectedPacient.tipo_avaliacao_atual.revisao_atual.tipos" :key="selection.tipo.code">
            {{ selection.tipo.label }}: {{ selection.opcao.label }}
          </span>
        </div>
        <p v-else class="panel-muted">Nenhuma avaliação disponível.</p>
        <p v-if="selectedPacient.tipo_avaliacao_atual?.revisao_atual?.observation" class="panel-muted">
          {{ selectedPacient.tipo_avaliacao_atual.revisao_atual.observation }}
        </p>
        <div class="panel-actions pacient-central-actions">
          <button type="button" class="panel-secondary" :disabled="busy || pacientRefreshBusy || !!pendingDeletion" @click="edit(selectedPacient)">Editar</button>
          <button type="button" class="panel-secondary" :disabled="busy || pacientRefreshBusy || !!pendingDeletion || !!pacientRefreshError || typesLoading || !!typesError" @click="startNewEvaluation(selectedPacient)">Nova avaliação</button>
          <button type="button" class="panel-secondary" :disabled="busy || pacientRefreshBusy || !!pendingDeletion" @click="openEvaluationHistory(selectedPacient)">Histórico</button>
          <button type="button" class="panel-secondary pacient-manager-icon-button pacient-central-delete" aria-label="Excluir paciente" title="Excluir paciente" :disabled="busy || pacientRefreshBusy || !!pendingDeletion" @click="requestRemoval(selectedPacient, $event)">
            <svg aria-hidden="true" viewBox="0 0 24 24">
              <path d="M4 7h16M10 4h4m-8 3 1 13h10l1-13M10 11v5m4-5v5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
            </svg>
          </button>
        </div>
        <p v-if="typesError" class="panel-notice" role="alert">{{ typesError }}</p>
        <div v-if="pendingDeletion" class="pacient-delete-confirmation" role="alertdialog" :aria-labelledby="`delete-title-${pendingDeletion.id}`" :aria-describedby="`delete-description-${pendingDeletion.id}`" @keydown.esc.prevent="cancelRemoval">
          <strong :id="`delete-title-${pendingDeletion.id}`">Confirmar exclusão</strong>
          <p :id="`delete-description-${pendingDeletion.id}`">Excluir {{ pendingDeletion.name }}? Essa ação não pode ser desfeita.</p>
          <div class="panel-actions">
            <button ref="deletionCancelButton" type="button" class="panel-secondary" :disabled="busy" @click="cancelRemoval">Cancelar</button>
            <button type="button" :disabled="busy" @click="remove(pendingDeletion)">Excluir paciente</button>
          </div>
        </div>
      </section>

      <div v-if="view === 'create' || view === 'edit'" class="pacient-manager-editor">
        <form class="panel-form" @submit.prevent="save">
          <h3 ref="screenTitle" tabindex="-1">{{ view === 'create' ? 'Novo paciente' : 'Editar paciente' }}</h3>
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
          <div v-if="editingId === null" class="pacient-initial-evaluation">
            <h4>Avaliação inicial</h4>
            <div class="panel-field">
              <label for="pacient-evaluated-at">Data da avaliação</label>
              <input
                id="pacient-evaluated-at"
                v-model="initialEvaluatedAt"
                type="date"
                required
              />
            </div>
            <div v-for="tipo in typeDefinitions" :key="tipo.code" class="panel-field">
              <label :for="`pacient-tipo-${tipo.code}`">{{ tipo.label }}</label>
              <select
                :id="`pacient-tipo-${tipo.code}`"
                v-model="initialSelections[tipo.code]"
                required
              >
                <option value="" disabled>Selecione uma opção</option>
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
              <label for="pacient-initial-evaluation-observation">
                Observação da avaliação
              </label>
              <textarea
                id="pacient-initial-evaluation-observation"
                v-model="initialEvaluationObservation"
                rows="3"
              ></textarea>
            </div>
          </div>
          <div class="panel-field">
            <label for="pacient-observation">Observação geral</label>
            <textarea id="pacient-observation" v-model="observation" rows="3"></textarea>
          </div>
          <p v-if="typesError" class="panel-notice" role="alert">
            {{ typesError }}
          </p>
          <div class="panel-actions">
            <button
              type="submit"
              :disabled="busy || paginationBusy || typesLoading || typesError !== ''"
            >
              {{ editingId === null ? 'Cadastrar' : 'Salvar' }}
            </button>
            <button
              type="button"
              class="panel-secondary"
              :disabled="busy"
              @click="view === 'create' ? showList() : cancelEdit()"
            >
              Cancelar
            </button>
          </div>
        </form>
      </div>

        <section
          v-if="view === 'history' && evaluationPacient"
          class="panel-card pacient-evaluation-panel"
          aria-labelledby="pacient-evaluations-title"
        >
          <h3 id="pacient-evaluations-title" ref="screenTitle" tabindex="-1">
            Avaliações de {{ evaluationPacient.name }}
          </h3>
          <div class="panel-actions pacient-evaluation-actions">
            <button type="button" class="panel-secondary" :disabled="evaluationHistoryBusy || typesLoading || !!typesError || !!pacientRefreshError || pacientRefreshBusy" @click="startNewEvaluation(evaluationPacient)">
              Nova avaliação
            </button>
          </div>

          <p v-if="evaluationHistoryBusy" class="panel-muted" role="status">
            Carregando avaliações...
          </p>
          <EvaluationHistoryList
            v-if="!evaluationHistoryBusy || evaluations.length > 0"
            :evaluations="evaluations"
            :expanded-id="expandedEvaluationId"
            :correction-disabled="typesLoading || !!typesError || !!evaluationError || pacientRefreshBusy"
            :busy="evaluationHistoryBusy"
            @correct="startCorrection"
            @toggle-versions="toggleEvaluationRevisions"
          />
          <PaginationControls
            label="Paginação de avaliações"
            :current-page="evaluationPage"
            :last-page="evaluationLastPage"
            :total="evaluationTotal"
            :disabled="evaluationHistoryBusy"
            @change="loadEvaluationHistory(evaluationPacient, $event)"
          />
          <p v-if="typesError" class="panel-notice" role="alert">{{ typesError }}</p>
          <p v-if="evaluationError" class="panel-notice" role="alert">
            {{ evaluationError }}
            <button type="button" class="panel-secondary" :disabled="evaluationHistoryBusy" @click="retryEvaluationHistory">Tentar novamente</button>
          </p>
        </section>

        <section v-if="view === 'evaluation' && evaluationPacient" class="panel-card pacient-evaluation-panel">
          <form
            v-if="evaluationMode"
            class="panel-form"
            @submit.prevent="saveEvaluation"
          >
            <h3 ref="screenTitle" tabindex="-1">
              {{ evaluationMode === 'new' ? 'Nova avaliação' : 'Corrigir avaliação' }} de {{ evaluationPacient.name }}
            </h3>
            <div class="panel-field">
              <label for="evaluation-date">Data da avaliação</label>
              <input
                id="evaluation-date"
                v-model="evaluationDate"
                type="date"
                required
              />
            </div>
            <div v-for="tipo in typeDefinitions" :key="tipo.code" class="panel-field">
              <label :for="`evaluation-tipo-${tipo.code}`">{{ tipo.label }}</label>
              <select
                :id="`evaluation-tipo-${tipo.code}`"
                v-model="evaluationSelections[tipo.code]"
                required
              >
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
              <label for="evaluation-observation">Observação da avaliação</label>
              <textarea
                id="evaluation-observation"
                v-model="evaluationObservation"
                rows="3"
              ></textarea>
            </div>
            <div v-if="evaluationMode === 'correct'" class="panel-field">
              <label for="correction-reason">Motivo da correção</label>
              <textarea
                id="correction-reason"
                v-model="correctionReason"
                rows="2"
                required
              ></textarea>
            </div>
            <div class="panel-actions">
              <button type="submit" :disabled="evaluationBusy || busy">
                {{ evaluationMode === 'new' ? 'Registrar avaliação' : 'Registrar correção' }}
              </button>
              <button
                type="button"
                class="panel-secondary"
                :disabled="evaluationBusy || busy"
                @click="cancelEvaluation"
              >
                Cancelar
              </button>
            </div>
          </form>
          <p v-if="evaluationError" class="panel-notice" role="alert">
            {{ evaluationError }}
          </p>
        </section>
      <div v-if="(view === 'central' || view === 'history') && pacientRefreshError" class="panel-notice" role="alert">
        Avaliação salva, mas não foi possível atualizar os dados do paciente. {{ pacientRefreshError }}
        <button type="button" class="panel-secondary" :disabled="pacientRefreshBusy" @click="refreshPacient">Tentar novamente</button>
      </div>
    </div>
  </section>
</template>
