<script setup lang="ts">
import { onMounted, ref } from 'vue'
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

const props = defineProps<{ token: string }>()

const pagination = ref<Paginated<Pacient>>({
  data: [],
  current_page: 1,
  last_page: 1,
  per_page: 20,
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
const requestedPage = ref(1)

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
  requestedPage.value = page
  const path = page === 1 ? '/pacients' : `/pacients?page=${page}`
  const next = await apiRequest<Paginated<Pacient>>(path)
  if (next.data.length === 0 && next.current_page > next.last_page) {
    requestedPage.value = next.last_page
    const fallbackPath =
      requestedPage.value === 1
        ? '/pacients'
        : `/pacients?page=${requestedPage.value}`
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

function edit(pacient: Pacient) {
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

const remove = (pacient: Pacient) =>
  run(async () => {
    await apiRequest<void>(`/pacients/${pacient.id}`, {
      method: 'DELETE',
      token: props.token,
    })
    if (editingId.value === pacient.id) resetForm()
    await loadPage()
  })

onMounted(() => loadPage(1))
</script>

<template>
  <section class="panel" aria-labelledby="pacients-title">
    <h2 id="pacients-title">Pacientes</h2>

    <form class="panel-form" @submit.prevent="save">
      <h3>{{ editingId === null ? 'Novo paciente' : 'Editar paciente' }}</h3>
      <div class="panel-field">
        <label for="pacient-name">Nome</label>
        <input id="pacient-name" v-model="name" maxlength="255" required />
      </div>
      <div class="panel-field">
        <label for="pacient-age">Idade</label>
        <input id="pacient-age" v-model.number="age" type="number" min="0" max="150" required />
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
        <button v-if="editingId !== null" type="button" class="panel-secondary" @click="resetForm">
          Cancelar
        </button>
      </div>
    </form>

    <p v-if="error" class="panel-notice" role="alert">{{ error }}</p>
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
      Nenhum paciente cadastrado.
    </p>
    <ul v-else class="panel-list" aria-label="Lista de pacientes">
      <li
        v-for="pacient in pagination.data"
        :key="pacient.id"
        class="panel-list-item"
      >
        <div>
          <strong>{{ pacient.name }}</strong>
          <span class="panel-muted"> · {{ pacient.age }} anos · Tipo {{ tipoLabel(pacient.tipo) }}</span>
          <p v-if="pacient.observation" class="panel-muted">{{ pacient.observation }}</p>
        </div>
        <div class="panel-actions">
          <button type="button" class="panel-secondary" :disabled="busy || paginationBusy" @click="edit(pacient)">
            Editar
          </button>
          <button type="button" class="panel-secondary" :disabled="busy || paginationBusy" @click="remove(pacient)">
            Excluir
          </button>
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
  </section>
</template>

<style src="../styles/panel.tokens.css"></style>
<style src="../styles/panel.css"></style>
