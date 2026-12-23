<script setup lang="ts">
import { computed } from 'vue'

interface DonutSegment {
  label: string
  value: number
  color: string
}

const props = withDefaults(
  defineProps<{
    segments: DonutSegment[]
    centerLabel?: string
    ariaLabel?: string
  }>(),
  {
    centerLabel: 'Total',
    ariaLabel: 'Distribuição',
  },
)

const normalizedSegments = computed(() =>
  props.segments.map((segment) => ({
    ...segment,
    value: Number.isFinite(segment.value) ? Math.max(0, segment.value) : 0,
  })),
)
const total = computed(() =>
  normalizedSegments.value.reduce((sum, segment) => sum + segment.value, 0),
)
const gradient = computed(() => {
  if (total.value === 0) return 'var(--donut-empty-color)'

  let position = 0
  const stops = normalizedSegments.value
    .filter((segment) => segment.value > 0)
    .map((segment) => {
      const start = position
      position += (segment.value / total.value) * 100
      return `${segment.color} ${start}% ${position}%`
    })

  return `conic-gradient(${stops.join(', ')})`
})
const accessibleLabel = computed(() => {
  const values = normalizedSegments.value
    .map((segment) => `${segment.label}: ${segment.value}`)
    .join(', ')
  return `${props.ariaLabel}. Total: ${total.value}. ${values}.`
})

function percentage(value: number): string {
  if (total.value === 0) return '0%'
  return `${Math.round((value / total.value) * 100)}%`
}
</script>

<template>
  <div class="donut-chart">
    <div class="donut-chart-graphic" role="img" :aria-label="accessibleLabel" :style="{ background: gradient }">
      <div class="donut-chart-center" aria-hidden="true">
        <strong>{{ total }}</strong>
        <span>{{ centerLabel }}</span>
      </div>
    </div>
    <ul class="donut-chart-legend" aria-label="Legenda do gráfico">
      <li v-for="segment in normalizedSegments" :key="segment.label">
        <span class="donut-chart-swatch" :style="{ backgroundColor: segment.color }" aria-hidden="true"></span>
        <span>{{ segment.label }}</span>
        <strong>{{ segment.value }}</strong>
        <span class="panel-muted">{{ percentage(segment.value) }}</span>
      </li>
    </ul>
  </div>
</template>

<style src="../styles/donut-chart.tokens.css"></style>
<style src="../styles/donut-chart.css"></style>
