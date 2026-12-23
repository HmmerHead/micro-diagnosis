<script
  setup
  lang="ts"
  generic="TFilters extends ListQueryFilterValues"
>
import type {
  ListFilterField as ListFilterDefinition,
  ListQueryFilterValue,
  ListQueryFilterValues,
} from '../composables/useListQuery'
import ListFilterFieldInput from './ListFilterField.vue'

const props = defineProps<{
  modelValue: TFilters
  fields: ListFilterDefinition[]
  busy?: boolean
  label?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: TFilters]
  apply: []
  clear: []
}>()

function updateField(key: string, value: ListQueryFilterValue) {
  emit('update:modelValue', { ...props.modelValue, [key]: value } as TFilters)
}
</script>

<template>
  <form
    class="list-filter-bar"
    role="search"
    :aria-label="label ?? 'Filtrar listagem'"
    @submit.prevent="emit('apply')"
  >
    <div class="list-filter-fields">
      <ListFilterFieldInput
        v-for="field in fields"
        :key="field.key"
        :field="field"
        :model-value="modelValue[field.key]"
        :busy="busy"
        @update:model-value="updateField(field.key, $event)"
      />
    </div>
    <div class="panel-actions list-filter-actions">
      <button type="submit" :disabled="busy">Filtrar</button>
      <button
        type="button"
        class="panel-secondary"
        :disabled="busy"
        @click="emit('clear')"
      >
        Limpar
      </button>
    </div>
  </form>
</template>
