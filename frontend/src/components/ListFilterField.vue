<script setup lang="ts">
import { computed, useId } from 'vue'
import type {
  ListFilterField,
  ListQueryFilterValue,
} from '../composables/useListQuery'

const props = defineProps<{
  field: ListFilterField
  modelValue: ListQueryFilterValue
  busy?: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: ListQueryFilterValue]
}>()

const generatedId = useId()
const fieldId = computed(() => `list-filter-${generatedId}-${props.field.key}`)
const scalarValue = computed(() => {
  if (
    props.modelValue === null ||
    props.modelValue === undefined ||
    Array.isArray(props.modelValue)
  ) {
    return ''
  }

  return String(props.modelValue)
})
const selectedValues = computed(() =>
  Array.isArray(props.modelValue)
    ? props.modelValue.map(String)
    : [scalarValue.value].filter(Boolean),
)

function inputValue(event: Event): string {
  return (event.target as HTMLInputElement | HTMLTextAreaElement).value
}

function selectValue(event: Event): string {
  return (event.target as HTMLSelectElement).value
}

function toggleOption(value: string) {
  const nextValues = selectedValues.value.includes(value)
    ? selectedValues.value.filter((item) => item !== value)
    : [...selectedValues.value, value]

  emit('update:modelValue', nextValues)
}
</script>

<template>
  <div class="panel-field list-filter-field">
    <span
      v-if="field.kind === 'multi-select'"
      :id="fieldId"
      class="list-filter-field-label"
    >
      {{ field.label }}
    </span>
    <div
      v-if="field.kind === 'multi-select'"
      class="list-filter-multi-options"
      role="group"
      :aria-labelledby="fieldId"
    >
      <label
        v-for="option in field.options ?? []"
        :key="option.value"
        class="list-filter-option"
        :class="{ 'list-filter-option-selected': selectedValues.includes(option.value) }"
      >
        <input
          type="checkbox"
          :value="option.value"
          :checked="selectedValues.includes(option.value)"
          :disabled="busy"
          @change="toggleOption(option.value)"
        />
        <span>{{ option.label }}</span>
      </label>
    </div>
    <template v-else>
      <label :for="fieldId">{{ field.label }}</label>
      <select
        v-if="field.kind === 'select'"
        :id="fieldId"
        :value="scalarValue"
        :disabled="busy"
        @change="emit('update:modelValue', selectValue($event))"
      >
        <option
          v-for="option in field.options ?? []"
          :key="option.value"
          :value="option.value"
        >
          {{ option.label }}
        </option>
      </select>
      <textarea
        v-else-if="field.kind === 'textarea'"
        :id="fieldId"
        :value="scalarValue"
        :maxlength="field.maxLength"
        :placeholder="field.placeholder"
        :disabled="busy"
        rows="2"
        @input="emit('update:modelValue', inputValue($event))"
      ></textarea>
      <input
        v-else
        :id="fieldId"
        :type="field.kind === 'number' ? 'number' : 'search'"
        :value="scalarValue"
        :maxlength="field.maxLength"
        :placeholder="field.placeholder"
        :disabled="busy"
        @input="emit('update:modelValue', inputValue($event))"
      />
    </template>
  </div>
</template>
