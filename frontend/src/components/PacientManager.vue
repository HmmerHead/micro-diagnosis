<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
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
import { useListQuery } from '../composables/useListQuery'
import { emptyPacientFilters, pacientFilterFields } from '../pacient-filters'

const props = defineProps<{ token: string }>()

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
const evaluationLastPage = ref(1)
const evaluationTotal = ref(0)
const expandedEvaluationId = ref<number | null>(null)
const evaluationMode = ref<'new' | 'correct' | null>(null)
const correctingEvaluationId = ref<number | null>(null)
const evaluationDate = ref(today())
const evaluationObservation = ref('')
const correctionReason = ref('')
const evaluationSelections = ref<Record<string, string>>({})
const evaluationBusy = ref(false)
const evaluationHistoryBusy = ref(false)
const evaluationError = ref('')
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
  return new Date().toISOString().slice(0, 10)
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
      tipo.opcoes[0]?.code ?? '',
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
  evaluationPage.value = 1
  evaluationLastPage.value = 1
  evaluationTotal.value = 0
  expandedEvaluationId.value = null
  correctionReason.value = ''
  evaluationError.value = ''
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

function edit(pacient: Pacient) {
  resetEvaluationPanel()
  pendingDeletion.value = null
  editingId.value = pacient.id
  name.value = pacient.name
  age.value = pacient.age
  observation.value = pacient.observation ?? ''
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

const save = () =>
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

    await apiRequest<Pacient>(
      editing ? `/pacients/${editingId.value}` : '/pacients',
      { method: editing ? 'PATCH' : 'POST', token: props.token, body },
    )
    resetForm()
    await loadPage()
  })

async function loadEvaluationHistory(pacient: Pacient, page = 1) {
  evaluationHistoryBusy.value = true
  evaluationError.value = ''
  try {
    const response = await apiRequest<Paginated<PacientTipoAvaliacao>>(
      `/patients/${pacient.id}/tipo-avaliacoes${page > 1 ? `?page=${page}` : ''}`,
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
  await loadEvaluationHistory(pacient, 1)
}

async function startNewEvaluation(pacient: Pacient) {
  evaluationPacient.value = pacient
  evaluationMode.value = 'new'
  correctingEvaluationId.value = null
  evaluationDate.value = today()
  evaluationObservation.value = ''
  correctionReason.value = ''
  evaluationSelections.value = selectionsFromRevision(
    pacient.tipo_avaliacao_atual?.revisao_atual,
  )
  await loadEvaluationHistory(pacient)
}

function startCorrection(avaliacao: PacientTipoAvaliacao) {
  const revision = avaliacao.revisao_atual
  if (!revision) return

  evaluationMode.value = 'correct'
  correctingEvaluationId.value = avaliacao.id
  evaluationDate.value = revision.evaluated_at
  evaluationObservation.value = revision.observation ?? ''
  correctionReason.value = ''
  evaluationSelections.value = selectionsFromRevision(revision)
}

async function toggleEvaluationRevisions(avaliacao: PacientTipoAvaliacao) {
  const pacient = evaluationPacient.value
  if (!pacient) return

  if (expandedEvaluationId.value === avaliacao.id) {
    expandedEvaluationId.value = null
    return
  }

  evaluationError.value = ''
  try {
    const detail = await apiRequest<PacientTipoAvaliacao>(
      `/patients/${pacient.id}/tipo-avaliacoes/${avaliacao.id}`,
    )
    evaluations.value = evaluations.value.map((item) =>
      item.id === detail.id ? detail : item,
    )
    expandedEvaluationId.value = avaliacao.id
  } catch (cause) {
    evaluationError.value =
      cause instanceof Error
        ? cause.message
        : 'Não foi possível carregar as versões.'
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
      } = evaluationPayload(
        evaluationDate.value,
        evaluationObservation.value,
        evaluationSelections.value,
      )
      const correcting =
        evaluationMode.value === 'correct' && correctingEvaluationId.value
      if (correcting) body.correction_reason = correctionReason.value

      const path = correcting
        ? `/patients/${pacient.id}/tipo-avaliacoes/${correctingEvaluationId.value}/correcoes`
        : `/patients/${pacient.id}/tipo-avaliacoes`
      await apiRequest<PacientTipoAvaliacao>(path, {
        method: 'POST',
        token: props.token,
        body,
      })

      evaluationMode.value = null
      correctingEvaluationId.value = null
      await Promise.all([loadPage(), loadEvaluationHistory(pacient)])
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
    if (editingId.value === pacient.id) resetForm()
    if (evaluationPacient.value?.id === pacient.id) resetEvaluationPanel()
    await loadPage()
  })

onMounted(async () => {
  await Promise.all([loadTypeDefinitions(), loadPage(1)])
})
</script>

<template>
  <section class="panel pacient-manager" aria-labelledby="pacients-title">
    <h2 id="pacients-title">Pacientes</h2>

    <div class="pacient-manager-layout">
      <section class="pacient-manager-list" aria-labelledby="pacients-list-title">
        <h3 id="pacients-list-title">Pacientes cadastrados</h3>

        <CollapsibleList label="pacientes cadastrados">
          <ListFilterBar
            :model-value="filters"
            :fields="filterFields"
            :busy="busy || paginationBusy"
            label="Filtrar pacientes"
            @update:model-value="setFilters"
            @apply="applyListingFilters"
            @clear="clearListingFilters"
          />
          <PaginationFeedback
            :loading="paginationBusy"
            :error="paginationError"
            :initial="!loaded"
            @retry="loadPage(requestedPage)"
          />

          <p
            v-if="loaded && !paginationBusy && pagination.data.length === 0"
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
              :class="{ 'panel-item-card-active': editingId === pacient.id }"
              :aria-current="editingId === pacient.id ? 'true' : undefined"
            >
              <div class="panel-item-content">
                <span class="panel-item-avatar" aria-hidden="true">
                  {{ pacient.name.charAt(0).toUpperCase() }}
                </span>
                <div class="panel-item-main">
                  <div class="panel-item-title">
                    <strong>{{ pacient.name }}</strong>
                    <span
                      v-if="editingId === pacient.id"
                      class="pacient-editing-label"
                    >
                      Em edição
                    </span>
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
                  :aria-pressed="editingId === pacient.id"
                  @click="edit(pacient)"
                >
                  {{ editingId === pacient.id ? 'Editando' : 'Editar' }}
                </button>
                <button
                  type="button"
                  class="panel-secondary"
                  :disabled="busy || typesLoading || typesError !== ''"
                  @click="startNewEvaluation(pacient)"
                >
                  Nova avaliação
                </button>
                <button
                  type="button"
                  class="panel-secondary"
                  :disabled="evaluationHistoryBusy"
                  @click="openEvaluationHistory(pacient)"
                >
                  Histórico
                </button>
                <button
                  type="button"
                  class="panel-secondary"
                  :disabled="busy || paginationBusy"
                  @click="requestRemoval(pacient, $event)"
                >
                  Excluir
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
        </CollapsibleList>
      </section>

      <div class="pacient-manager-editor">
        <form class="panel-form" @submit.prevent="save">
          <h3>{{ editingId === null ? 'Novo paciente' : 'Editar paciente' }}</h3>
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
              v-if="editingId !== null"
              type="button"
              class="panel-secondary"
              @click="resetForm"
            >
              Cancelar edição
            </button>
          </div>
        </form>
        <p v-if="error" class="panel-notice" role="alert">{{ error }}</p>

        <section
          v-if="evaluationPacient"
          class="panel-card pacient-evaluation-panel"
          aria-labelledby="pacient-evaluations-title"
        >
          <div class="panel-actions">
            <h3 id="pacient-evaluations-title">
              Avaliações de {{ evaluationPacient.name }}
            </h3>
            <button type="button" class="panel-secondary" @click="startNewEvaluation(evaluationPacient)">
              Nova avaliação
            </button>
            <button type="button" class="panel-secondary" @click="resetEvaluationPanel">
              Fechar
            </button>
          </div>

          <p v-if="evaluationHistoryBusy" class="panel-muted" role="status">
            Carregando avaliações...
          </p>
          <ol
            v-else
            class="panel-card-list"
            aria-label="Histórico de avaliações"
          >
            <li
              v-for="avaliacao in evaluations"
              :key="avaliacao.id"
              class="panel-item-card"
            >
              <strong>
                {{ avaliacao.revisao_atual?.evaluated_at }}
                <span v-if="(avaliacao.revisao_atual?.revision ?? 1) > 1">
                  — corrigida
                </span>
              </strong>
              <div class="panel-item-metadata">
                <span
                  v-for="selection in avaliacao.revisao_atual?.tipos ?? []"
                  :key="selection.tipo.code"
                >
                  {{ selection.tipo.label }}: {{ selection.opcao.label }}
                </span>
              </div>
              <p
                v-if="avaliacao.revisao_atual?.observation"
                class="panel-muted"
              >
                {{ avaliacao.revisao_atual.observation }}
              </p>
              <button
                type="button"
                class="panel-secondary"
                :disabled="!avaliacao.revisao_atual"
                @click="startCorrection(avaliacao)"
              >
                Corrigir
              </button>
              <button
                type="button"
                class="panel-secondary"
                @click="toggleEvaluationRevisions(avaliacao)"
              >
                {{
                  expandedEvaluationId === avaliacao.id
                    ? 'Ocultar versões'
                    : 'Ver versões'
                }}
              </button>
              <ol
                v-if="expandedEvaluationId === avaliacao.id"
                class="panel-card-list"
                aria-label="Versões da avaliação"
              >
                <li
                  v-for="revisao in avaliacao.revisoes ?? []"
                  :key="revisao.id"
                >
                  <strong>Versão {{ revisao.revision }}</strong>
                  <span>{{ revisao.evaluated_at }}</span>
                  <span v-if="revisao.correction_reason">
                    Correção: {{ revisao.correction_reason }}
                  </span>
                  <div class="panel-item-metadata">
                    <span
                      v-for="selection in revisao.tipos"
                      :key="selection.tipo.code"
                    >
                      {{ selection.tipo.label }}: {{ selection.opcao.label }}
                    </span>
                  </div>
                  <p v-if="revisao.observation" class="panel-muted">
                    {{ revisao.observation }}
                  </p>
                </li>
              </ol>
            </li>
          </ol>
          <PaginationControls
            label="Paginação de avaliações"
            :current-page="evaluationPage"
            :last-page="evaluationLastPage"
            :total="evaluationTotal"
            :disabled="evaluationHistoryBusy"
            @change="loadEvaluationHistory(evaluationPacient, $event)"
          />

          <form
            v-if="evaluationMode"
            class="panel-form"
            @submit.prevent="saveEvaluation"
          >
            <h4>
              {{ evaluationMode === 'new' ? 'Nova avaliação' : 'Corrigir avaliação' }}
            </h4>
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
                @click="evaluationMode = null"
              >
                Cancelar
              </button>
            </div>
          </form>
          <p v-if="evaluationError" class="panel-notice" role="alert">
            {{ evaluationError }}
          </p>
        </section>
      </div>
    </div>
  </section>
</template>
