<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import type { Pacient, PacientTipo, Paginated } from '../../api'
import { useListQuery } from '../../composables/useListQuery'
import { deletePacient, fetchPacients } from '../../pacient-actions'
import { emptyPacientFilters, pacientFilterFields } from '../../pacient-filters'
import CollapsibleList from '../CollapsibleList.vue'
import ListFilterBar from '../ListFilterBar.vue'
import PaginationControls from '../PaginationControls.vue'
import PaginationFeedback from '../PaginationFeedback.vue'
import PacientDeleteConfirmation from './PacientDeleteConfirmation.vue'

const props = defineProps<{
  token: string
  types: PacientTipo[]
  typesError: string
}>()

const emit = defineEmits<{
  busyChange: [busy: boolean]
  open: [pacient: Pacient]
}>()

const pagination = ref<Paginated<Pacient>>({
  data: [],
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
})
const loaded = ref(false)
const paginationBusy = ref(false)
const paginationError = ref('')
const deletionBusy = ref(false)
const deletionError = ref('')
const visible = ref(true)
const pendingDeletion = ref<Pacient | null>(null)
const deletionTrigger = ref<HTMLButtonElement | null>(null)
const deleteConfirmation = ref<
  | InstanceType<typeof PacientDeleteConfirmation>[]
  | InstanceType<typeof PacientDeleteConfirmation>
  | null
>(null)
const title = ref<HTMLElement | null>(null)
const filterFields = computed(() => pacientFilterFields(props.types))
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

async function fetchPage(page: number) {
  setRequestedPage(page)
  const next = await fetchPacients(buildPath('/pacients', page))
  if (next.data.length === 0 && next.current_page > next.last_page) {
    setRequestedPage(next.last_page)
    pagination.value = await fetchPacients(buildPath('/pacients'))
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

function openPacient(pacient: Pacient) {
  visible.value = false
  emit('open', pacient)
}

async function clearListingFilters() {
  clearFilters()
  await loadPage(1)
}

async function requestRemoval(pacient: Pacient, event: MouseEvent) {
  deletionTrigger.value = event.currentTarget as HTMLButtonElement
  pendingDeletion.value = pacient
  deletionError.value = ''
  await nextTick()
  const confirmation = Array.isArray(deleteConfirmation.value)
    ? deleteConfirmation.value[0]
    : deleteConfirmation.value
  confirmation?.focusCancel()
}

async function cancelRemoval() {
  pendingDeletion.value = null
  deletionError.value = ''
  await nextTick()
  deletionTrigger.value?.focus()
  deletionTrigger.value = null
}

async function remove(pacient: Pacient) {
  deletionBusy.value = true
  emit('busyChange', true)
  deletionError.value = ''
  try {
    await deletePacient(pacient.id, props.token)
    pendingDeletion.value = null
    deletionTrigger.value = null
    await loadPage()
  } catch (cause) {
    deletionError.value =
      cause instanceof Error ? cause.message : 'Erro inesperado.'
  } finally {
    deletionBusy.value = false
    emit('busyChange', false)
  }
}

defineExpose({
  refresh: loadPage,
  focusTitle: async () => {
    visible.value = true
    await nextTick()
    title.value?.focus()
  },
})

onMounted(() => loadPage(1))
</script>

<template>
  <section
    v-if="visible"
    class="pacient-manager-list"
    aria-labelledby="pacients-title"
    aria-describedby="pacients-list-title"
  >
    <p
      id="pacients-list-title"
      ref="title"
      class="panel-muted pacient-manager-description"
      tabindex="-1"
    >
      Consulte e filtre pacientes cadastrados, acesse seus dados ou cadastre um
      novo paciente.
    </p>
    <p v-if="typesError" class="panel-notice" role="alert">{{ typesError }}</p>
    <p v-if="deletionError" class="panel-notice" role="alert">
      {{ deletionError }}
    </p>

    <CollapsibleList label="pacientes cadastrados">
      <template #filter>
        <ListFilterBar
          :model-value="filters"
          :fields="filterFields"
          :busy="deletionBusy || paginationBusy"
          label="Filtrar pacientes"
          @update:model-value="setFilters"
          @apply="applyListingFilters"
          @clear="clearListingFilters"
        />
      </template>
      <div
        class="pacient-manager-results"
        :class="{ 'pacient-manager-results-loading': paginationBusy }"
      >
        <PaginationFeedback
          :loading="paginationBusy"
          :error="paginationError"
          :initial="!loaded"
          @retry="loadPage(requestedPage)"
        />
        <div
          class="pacient-manager-results-content"
          :aria-busy="paginationBusy"
        >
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
                      v-for="selection in pacient.tipo_avaliacao_atual
                        ?.revisao_atual?.tipos ?? []"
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
                  :disabled="deletionBusy || paginationBusy"
                  @click="openPacient(pacient)"
                >
                  Acessar paciente
                </button>
                <button
                  type="button"
                  class="panel-secondary pacient-manager-icon-button"
                  aria-label="Excluir paciente"
                  title="Excluir paciente"
                  :disabled="deletionBusy || paginationBusy"
                  @click="requestRemoval(pacient, $event)"
                >
                  <svg aria-hidden="true" viewBox="0 0 24 24">
                    <path
                      d="M4 7h16M10 4h4m-8 3 1 13h10l1-13M10 11v5m4-5v5"
                      fill="none"
                      stroke="currentColor"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                    />
                  </svg>
                </button>
              </div>
              <PacientDeleteConfirmation
                v-if="pendingDeletion?.id === pacient.id"
                ref="deleteConfirmation"
                :pacient="pacient"
                :busy="deletionBusy"
                @cancel="cancelRemoval"
                @confirm="remove"
              />
            </li>
          </ul>
          <PaginationControls
            label="Paginação de pacientes"
            :current-page="pagination.current_page"
            :last-page="pagination.last_page"
            :total="pagination.total"
            :disabled="deletionBusy || paginationBusy"
            @change="loadPage"
          />
        </div>
      </div>
    </CollapsibleList>
  </section>
</template>
