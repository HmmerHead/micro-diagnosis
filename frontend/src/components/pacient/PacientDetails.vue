<script setup lang="ts">
import { nextTick, ref } from 'vue'
import type { Pacient } from '../../api'
import PacientDeleteConfirmation from './PacientDeleteConfirmation.vue'

defineProps<{
  pacient: Pacient
  busy: boolean
  refreshBusy: boolean
  typesLoading: boolean
  typesError: string
  refreshError: string
}>()

const emit = defineEmits<{
  edit: []
  newEvaluation: []
  history: []
  remove: [pacient: Pacient]
}>()

const title = ref<HTMLElement | null>(null)
const pendingDeletion = ref<Pacient | null>(null)
const deletionTrigger = ref<HTMLButtonElement | null>(null)
const deleteConfirmation = ref<InstanceType<
  typeof PacientDeleteConfirmation
> | null>(null)

async function requestRemoval(pacient: Pacient, event: MouseEvent) {
  deletionTrigger.value = event.currentTarget as HTMLButtonElement
  pendingDeletion.value = pacient
  await nextTick()
  deleteConfirmation.value?.focusCancel()
}

async function cancelRemoval() {
  pendingDeletion.value = null
  await nextTick()
  deletionTrigger.value?.focus()
  deletionTrigger.value = null
}

defineExpose({
  focusTitle: () => title.value?.focus(),
})
</script>

<template>
  <section
    class="pacient-manager-editor"
    aria-labelledby="pacient-central-title"
  >
    <h3 id="pacient-central-title" ref="title" tabindex="-1">
      {{ pacient.name }}
    </h3>
    <p>{{ pacient.age }} anos</p>
    <p v-if="pacient.observation">{{ pacient.observation }}</p>
    <h4>Avaliação atual</h4>
    <div
      v-if="pacient.tipo_avaliacao_atual?.revisao_atual"
      class="panel-item-metadata"
    >
      <span>
        {{ pacient.tipo_avaliacao_atual.revisao_atual.evaluated_at }}
      </span>
      <span
        v-for="selection in pacient.tipo_avaliacao_atual.revisao_atual.tipos"
        :key="selection.tipo.code"
      >
        {{ selection.tipo.label }}: {{ selection.opcao.label }}
      </span>
    </div>
    <p v-else class="panel-muted">Nenhuma avaliação disponível.</p>
    <p
      v-if="pacient.tipo_avaliacao_atual?.revisao_atual?.observation"
      class="panel-muted"
    >
      {{ pacient.tipo_avaliacao_atual.revisao_atual.observation }}
    </p>
    <div class="panel-actions pacient-central-actions">
      <button
        type="button"
        class="panel-secondary"
        :disabled="busy || refreshBusy || !!pendingDeletion"
        @click="emit('edit')"
      >
        Editar
      </button>
      <button
        type="button"
        class="panel-secondary"
        :disabled="
          busy ||
          refreshBusy ||
          !!pendingDeletion ||
          !!refreshError ||
          typesLoading ||
          !!typesError
        "
        @click="emit('newEvaluation')"
      >
        Nova avaliação
      </button>
      <button
        type="button"
        class="panel-secondary"
        :disabled="busy || refreshBusy || !!pendingDeletion"
        @click="emit('history')"
      >
        Histórico
      </button>
      <button
        type="button"
        class="panel-secondary pacient-manager-icon-button pacient-central-delete"
        aria-label="Excluir paciente"
        title="Excluir paciente"
        :disabled="busy || refreshBusy || !!pendingDeletion"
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
    <p v-if="typesError" class="panel-notice" role="alert">{{ typesError }}</p>
    <PacientDeleteConfirmation
      v-if="pendingDeletion"
      ref="deleteConfirmation"
      :pacient="pendingDeletion"
      :busy="busy"
      @cancel="cancelRemoval"
      @confirm="emit('remove', $event)"
    />
  </section>
</template>
