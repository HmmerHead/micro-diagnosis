<script setup lang="ts">
import { ref } from 'vue'
import type { Pacient } from '../../api'

defineProps<{
  pacient: Pacient
  busy?: boolean
}>()

const emit = defineEmits<{
  cancel: []
  confirm: [pacient: Pacient]
}>()
const cancelButton = ref<HTMLButtonElement | null>(null)

defineExpose({
  focusCancel: () => cancelButton.value?.focus(),
})
</script>

<template>
  <div
    class="pacient-delete-confirmation"
    role="alertdialog"
    :aria-labelledby="`delete-title-${pacient.id}`"
    :aria-describedby="`delete-description-${pacient.id}`"
    @keydown.esc.prevent="emit('cancel')"
  >
    <strong :id="`delete-title-${pacient.id}`">Confirmar exclusão</strong>
    <p :id="`delete-description-${pacient.id}`">
      Excluir {{ pacient.name }}? Essa ação não pode ser desfeita.
    </p>
    <div class="panel-actions">
      <button
        ref="cancelButton"
        type="button"
        class="panel-secondary"
        :disabled="busy"
        @click="emit('cancel')"
      >
        Cancelar
      </button>
      <button
        type="button"
        :disabled="busy"
        @click="emit('confirm', pacient)"
      >
        Excluir paciente
      </button>
    </div>
  </div>
</template>
