<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue'
import {
  apiRequest,
  type Pacient,
  type PacientInput,
  type PacientTipo,
  type Paginated,
  TIPOS,
  tipoLabel,
} from '../api'
import PaginationFeedback from './PaginationFeedback.vue'
import PaginationControls from './PaginationControls.vue'
import ListFilterBar from './ListFilterBar.vue'
import CollapsibleList from './CollapsibleList.vue'
import { useListQuery } from '../composables/useListQuery'
import { emptyPacientFilters, PACIENT_FILTER_FIELDS } from '../pacient-filters'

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
const tipo = ref<PacientTipo>('um')
const busy = ref(false)
const error = ref('')
const loaded = ref(false)
const paginationBusy = ref(false)
const paginationError = ref('')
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

function resetForm() {
  editingId.value = null
  name.value = ''
  age.value = null
  observation.value = ''
  tipo.value = 'um'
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

async function applyListingFilters() {
  applyFilters()
  await loadPage(1)
}

async function clearListingFilters() {
  clearFilters()
  await loadPage(1)
}

function edit(pacient: Pacient) {
  pendingDeletion.value = null
  editingId.value = pacient.id
  name.value = pacient.name
  age.value = pacient.age
  observation.value = pacient.observation ?? ''
  tipo.value = pacient.tipo
}

const save = () =>
  run(async () => {
    const body: PacientInput = {
      name: name.value,
      age: Number(age.value),
      observation: observation.value.trim() === '' ? null : observation.value,
      tipo: tipo.value,
    }
    const editing = editingId.value !== null
    await apiRequest<Pacient>(
      editing ? `/pacients/${editingId.value}` : '/pacients',
      { method: editing ? 'PATCH' : 'POST', token: props.token, body },
    )
    resetForm()
    await loadPage()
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
    await loadPage()
  })

onMounted(() => loadPage(1))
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
            :fields="PACIENT_FILTER_FIELDS"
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
                    <span>Tipo {{ tipoLabel(pacient.tipo) }}</span>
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
          <div class="panel-field">
            <label for="pacient-tipo">Tipo</label>
            <select id="pacient-tipo" v-model="tipo" required>
              <option v-for="item in TIPOS" :key="item.value" :value="item.value">
                {{ item.label }}
              </option>
            </select>
          </div>
          <div class="panel-field">
            <label for="pacient-observation">Observação</label>
            <textarea id="pacient-observation" v-model="observation" rows="3"></textarea>
          </div>
          <div class="panel-actions">
            <button type="submit" :disabled="busy || paginationBusy">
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
      </div>
    </div>
  </section>
</template>
