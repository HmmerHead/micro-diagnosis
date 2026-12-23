import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import DashboardPanel from '../components/DashboardPanel.vue'

const dashboard = {
  total: 5,
  ranking_por_tipo: [
    { tipo: 'quatro', label: 'Quatro', total: 2, posicao: 1 },
    { tipo: 'um', label: 'Um', total: 1, posicao: 2 },
    { tipo: 'dois', label: 'Dois', total: 1, posicao: 3 },
    { tipo: 'tres', label: 'Três', total: 1, posicao: 4 },
  ],
  pacientes: [
    { id: 1, name: 'Ana', age: 30, observation: null, tipo: 'quatro' },
    { id: 2, name: 'Bia', age: 41, observation: null, tipo: 'um' },
  ],
}

afterEach(() => {
  vi.unstubAllGlobals()
})

it('composes independent dashboard cards and a type distribution chart', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => dashboard,
    }),
  )

  const wrapper = mount(DashboardPanel)
  expect(wrapper.text()).toContain('Carregando')
  await flushPromises()

  expect(wrapper.findAll('.dashboard-section')).toHaveLength(3)
  expect(wrapper.get('.dashboard-pacient-list-total').text()).toContain(
    '5pacientes cadastrados',
  )
  expect(wrapper.get('[role="img"]').attributes('aria-label')).toContain(
    'Distribuição de pacientes por tipo',
  )
  expect(
    wrapper.get('[aria-label="Ranking por tipo"]').findAll('li'),
  ).toHaveLength(4)
  expect(wrapper.get('[aria-label="Pacientes por tipo"]').text()).toContain(
    'Ana',
  )
  wrapper.unmount()
})

it('shows dashboard request failures', async () => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: false, status: 500 }))
  const wrapper = mount(DashboardPanel)
  await flushPromises()

  expect(wrapper.get('[role="alert"]').text()).toContain(
    'Não foi possível concluir a operação.',
  )
  expect(wrapper.findAll('.dashboard-section')).toHaveLength(0)
  wrapper.unmount()
})
