import { mount } from '@vue/test-utils'
import { expect, it } from 'vitest'
import DonutChart from '../components/DonutChart.vue'

it('renders proportional segments and an accessible textual equivalent', () => {
  const wrapper = mount(DonutChart, {
    props: {
      centerLabel: 'pacientes',
      ariaLabel: 'Distribuição por tipo',
      segments: [
        { label: 'Tipo Um', value: 3, color: '#2563eb' },
        { label: 'Tipo Dois', value: 1, color: '#0f9f8f' },
        { label: 'Tipo Três', value: -2, color: '#d97706' },
      ],
    },
  })

  const graphic = wrapper.get('[role="img"]')
  expect(graphic.attributes('aria-label')).toContain(
    'Distribuição por tipo. Total: 4.',
  )
  expect(graphic.attributes('style')).toContain('conic-gradient')
  expect(graphic.attributes('style')).toContain('75%')
  expect(wrapper.get('.donut-chart-center').text()).toContain('4pacientes')
  expect(
    wrapper.get('[aria-label="Legenda do gráfico"]').findAll('li')[0].text(),
  ).toBe('Tipo Um375%')
  wrapper.unmount()
})

it('renders an empty chart without invalid percentages', () => {
  const wrapper = mount(DonutChart, {
    props: {
      segments: [{ label: 'Sem pacientes', value: 0, color: '#2563eb' }],
    },
  })

  expect(wrapper.get('[role="img"]').attributes('aria-label')).toContain(
    'Total: 0',
  )
  expect(wrapper.get('.donut-chart-legend').text()).toBe('Sem pacientes00%')
  expect(wrapper.get('.donut-chart-graphic').attributes('style')).toContain(
    'var(--donut-empty-color)',
  )
  wrapper.unmount()
})
