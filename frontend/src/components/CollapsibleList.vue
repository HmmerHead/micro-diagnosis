<script setup lang="ts">
import { computed, ref, useId } from 'vue'

const props = withDefaults(
  defineProps<{
    label: string
    collapsible?: boolean
    initiallyVisible?: boolean
  }>(),
  {
    collapsible: true,
    initiallyVisible: true,
  },
)

const visible = ref(props.initiallyVisible)
const generatedId = useId()
const contentId = computed(() => `collapsible-list-${generatedId}`)
const contentVisible = computed(() => !props.collapsible || visible.value)
const toggleLabel = computed(() =>
  visible.value
    ? `Ocultar filtros e listagem de ${props.label}`
    : `Mostrar filtros e listagem de ${props.label}`,
)
</script>

<template>
  <section class="collapsible-list" :aria-label="label">
    <div v-if="collapsible" class="collapsible-list-toolbar">
      <button
        type="button"
        class="panel-secondary collapsible-list-toggle"
        :aria-expanded="visible"
        :aria-controls="contentId"
        :aria-label="toggleLabel"
        @click="visible = !visible"
      >
        <svg aria-hidden="true" viewBox="0 0 24 24">
          <path
            v-if="visible"
            d="m6 15 6-6 6 6"
            fill="none"
            stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
          />
          <path
            v-else
            d="m6 9 6 6 6-6"
            fill="none"
            stroke="currentColor"
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
          />
        </svg>
        {{ visible ? 'Ocultar' : 'Mostrar' }}
      </button>
    </div>
    <div
      :id="contentId"
      v-show="contentVisible"
      class="collapsible-list-content"
    >
      <slot />
    </div>
  </section>
</template>
