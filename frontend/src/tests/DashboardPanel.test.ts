import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import DashboardPanel from '../components/DashboardPanel.vue'

const dashboard = {
  total: 5,
  ranking_por_tipo: [
    {
      tipo: 'tipo_a',
      label: 'Flora',
      opcoes: [
        { opcao: '1', label: '1', total: 3, posicao: 1 },
        { opcao: '3', label: '3', total: 1, posicao: 2 },
        { opcao: '2', label: '2', total: 1, posicao: 3 },
      ],
    },
    {
      tipo: 'tipo_b',
      label: 'Candidiase',
      opcoes: [
        { opcao: 'sim', label: 'Sim', total: 4, posicao: 1 },
        { opcao: 'nao', label: 'Não', total: 1, posicao: 2 },
      ],
    },
    {
      tipo: 'tipo_c',
      label: 'Célula',
      opcoes: [
        { opcao: 'superficial', label: 'Superficial', total: 3, posicao: 1 },
        {
          opcao: 'intermediaria',
          label: 'Intermediária',
          total: 1,
          posicao: 2,
        },
        {
          opcao: 'profunda',
          label: 'Profunda',
          total: 1,
          posicao: 3,
        },
      ],
    },
  ],
}

afterEach(() => {
  vi.unstubAllGlobals()
})

it('shows filters beside the grouped rankings and distributions', async () => {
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

  const filter = wrapper.get('form[aria-label="Filtrar dashboard"]')
  const grid = wrapper.get('.dashboard-panel-grid')
  expect(wrapper.get('.dashboard-panel-layout').classes()).toContain(
    'dashboard-panel-layout',
  )
  expect(wrapper.get('.dashboard-panel-filter').find('form').element).toBe(
    filter.element,
  )
  expect(
    wrapper.get('.dashboard-panel-content').find('.dashboard-panel-grid')
      .element,
  ).toBe(grid.element)
  expect(wrapper.findAll('.dashboard-section')).toHaveLength(2)
  expect(wrapper.findAll('[role="img"]')).toHaveLength(3)
  expect(
    wrapper.get('[aria-label="Ranking por tipo"]').findAll('li'),
  ).toHaveLength(8)
  expect(wrapper.find('[aria-label="Pacientes por avaliação"]').exists()).toBe(
    false,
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

it('applies filters to dashboard metrics', async () => {
  const filteredDashboard = {
    ...dashboard,
    total: 2,
    ranking_por_tipo: dashboard.ranking_por_tipo.map((tipo, index) => ({
      ...tipo,
      opcoes: tipo.opcoes.map((opcao) => ({
        ...opcao,
        total: index === 0 && ['1', '3'].includes(opcao.opcao) ? 1 : 0,
      })),
    })),
  }
  const fetchMock = vi
    .fn()
    .mockResolvedValueOnce({
      ok: true,
      status: 200,
      json: async () => dashboard,
    })
    .mockResolvedValueOnce({
      ok: true,
      status: 200,
      json: async () => filteredDashboard,
    })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(DashboardPanel)
  await flushPromises()

  const filterForm = wrapper.get('form[aria-label="Filtrar dashboard"]')
  await filterForm.get('input').setValue('Ana')
  await filterForm.findAll('input[type="checkbox"]')[0].setValue(true)
  await filterForm.findAll('input[type="checkbox"]')[1].setValue(true)
  await filterForm.trigger('submit')
  await flushPromises()

  const filteredUrl = new URL(fetchMock.mock.calls[1][0], 'http://localhost')
  expect(filteredUrl.searchParams.get('name')).toBe('Ana')
  expect(filteredUrl.searchParams.getAll('tipos[tipo_a][]')).toEqual(['1', '3'])
  expect(filteredUrl.searchParams.has('page')).toBe(false)
  expect(wrapper.get('[aria-label="Ranking por tipo"]').text()).toContain('2')
  wrapper.unmount()
})

it('clears dashboard filters', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => dashboard,
    }),
  )
  const wrapper = mount(DashboardPanel)
  await flushPromises()

  const filterForm = wrapper.get('form[aria-label="Filtrar dashboard"]')
  await filterForm.get('input').setValue('Ana')
  await filterForm.find('button[type="button"]').trigger('click')
  await flushPromises()

  expect(filterForm.get<HTMLInputElement>('input').element.value).toBe('')
  wrapper.unmount()
})
