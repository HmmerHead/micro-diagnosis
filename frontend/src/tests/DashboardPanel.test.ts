import { flushPromises, mount } from '@vue/test-utils'
import { nextTick } from 'vue'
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
  pacientes: {
    data: [
      { id: 1, name: 'Ana', age: 30, observation: null, tipo: 'quatro' },
      { id: 2, name: 'Bia', age: 41, observation: null, tipo: 'um' },
    ],
    current_page: 1,
    last_page: 2,
    per_page: 2,
    total: 5,
  },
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
  expect(wrapper.get('[aria-label="Pacientes por tipo"]').classes()).toContain(
    'panel-card-list',
  )
  expect(
    wrapper.findAll('.dashboard-pacient-list-items .panel-item-card'),
  ).toHaveLength(2)
  expect(
    wrapper.findAll('.dashboard-pacient-list-items .panel-item-avatar'),
  ).toHaveLength(2)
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

it('loads the next dashboard patient page', async () => {
  const secondPage = {
    ...dashboard,
    pacientes: {
      ...dashboard.pacientes,
      data: [{ id: 3, name: 'Caio', age: 22, observation: null, tipo: 'tres' }],
      current_page: 2,
    },
  }
  let resolveSecondPage: ((response: unknown) => void) | undefined
  const fetchMock = vi.fn(async (url: string) => {
    if (url.endsWith('page=2')) {
      return new Promise((resolve) => {
        resolveSecondPage = resolve
      })
    }
    return {
      ok: true,
      status: 200,
      json: async () => dashboard,
    }
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(DashboardPanel)
  await flushPromises()

  await wrapper
    .get('[aria-label="Paginação de pacientes do dashboard"]')
    .findAll('button')[1]
    .trigger('click')
  await nextTick()

  expect(fetchMock.mock.calls[1][0]).toBe('/api/v1/dashboard?page=2')
  expect(wrapper.get('[aria-label="Pacientes por tipo"]').text()).toContain(
    'Ana',
  )
  expect(wrapper.get('[role="status"]').text()).toContain('Atualizando')

  resolveSecondPage?.({
    ok: true,
    status: 200,
    json: async () => secondPage,
  })
  await flushPromises()

  expect(wrapper.get('[aria-label="Pacientes por tipo"]').text()).toContain(
    'Caio',
  )
  wrapper.unmount()
})

it('keeps dashboard data visible and retries a failed page request', async () => {
  let attempts = 0
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) => {
      if (!url.endsWith('page=2')) {
        return {
          ok: true,
          status: 200,
          json: async () => dashboard,
        }
      }
      attempts += 1
      return attempts === 1
        ? { ok: false, status: 500 }
        : {
            ok: true,
            status: 200,
            json: async () => ({
              ...dashboard,
              pacientes: {
                ...dashboard.pacientes,
                data: [
                  {
                    id: 3,
                    name: 'Caio',
                    age: 22,
                    observation: null,
                    tipo: 'tres',
                  },
                ],
                current_page: 2,
              },
            }),
          }
    }),
  )
  const wrapper = mount(DashboardPanel)
  await flushPromises()
  await wrapper
    .get('[aria-label="Paginação de pacientes do dashboard"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  expect(wrapper.get('[aria-label="Pacientes por tipo"]').text()).toContain(
    'Ana',
  )
  expect(wrapper.get('[role="alert"]').text()).toContain(
    'Não foi possível concluir a operação.',
  )

  await wrapper.get('.pagination-feedback-error button').trigger('click')
  await flushPromises()

  expect(wrapper.get('[aria-label="Pacientes por tipo"]').text()).toContain(
    'Caio',
  )
  expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  wrapper.unmount()
})

it('filters dashboard metrics and patients together', async () => {
  const filteredDashboard = {
    total: 2,
    ranking_por_tipo: [
      { tipo: 'quatro', label: 'Quatro', total: 1, posicao: 1 },
      { tipo: 'um', label: 'Um', total: 1, posicao: 2 },
      { tipo: 'tres', label: 'Três', total: 0, posicao: 3 },
      { tipo: 'dois', label: 'Dois', total: 0, posicao: 4 },
    ],
    pacientes: {
      ...dashboard.pacientes,
      data: [
        {
          id: 4,
          name: 'Ana Maria',
          age: 28,
          observation: null,
          tipo: 'quatro',
        },
        {
          id: 5,
          name: 'Ana Lima',
          age: 34,
          observation: null,
          tipo: 'um',
        },
      ],
      last_page: 1,
      total: 2,
    },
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
  await filterForm.findAll('input[type="checkbox"]')[3].setValue(true)
  await filterForm.trigger('submit')
  await flushPromises()

  const filteredUrl = new URL(fetchMock.mock.calls[1][0], 'http://localhost')
  expect(filteredUrl.searchParams.get('name')).toBe('Ana')
  expect(filteredUrl.searchParams.getAll('tipo[]')).toEqual(['um', 'quatro'])
  expect(wrapper.get('.dashboard-pacient-list-total').text()).toContain(
    '2pacientes cadastrados',
  )
  expect(wrapper.get('[aria-label="Pacientes por tipo"]').text()).toContain(
    'Ana Maria',
  )
  expect(
    wrapper
      .get('.dashboard-pacient-list .collapsible-list')
      .find('form[aria-label="Filtrar dashboard"]')
      .exists(),
  ).toBe(true)
  expect(wrapper.get('[aria-label="Ranking por tipo"]').text()).toContain(
    'Tipo Quatro1',
  )
  wrapper.unmount()
})
