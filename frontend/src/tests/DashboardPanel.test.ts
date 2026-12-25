import { flushPromises, mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import { afterEach, expect, it, vi } from 'vitest'
import DashboardPanel from '../components/DashboardPanel.vue'

function pacient(id: number, name: string, age: number) {
  return {
    id,
    name,
    age,
    observation: null,
    tipo_avaliacao_atual: {
      id: id + 10,
      created_at: '2026-01-10T10:00:00Z',
      revisao_atual: {
        id: id + 20,
        revision: 1,
        evaluated_at: '2026-01-10',
        observation: null,
        correction_reason: null,
        is_correction: false,
        created_at: '2026-01-10T10:00:00Z',
        tipos: [
          {
            tipo: { code: 'tipo_a', label: 'Flora' },
            opcao: { code: '1', label: '1' },
          },
          {
            tipo: { code: 'tipo_b', label: 'Candidiase' },
            opcao: { code: 'sim', label: 'Sim' },
          },
          {
            tipo: { code: 'tipo_c', label: 'Célula' },
            opcao: { code: 'superficial', label: 'Superficial' },
          },
        ],
      },
    },
  }
}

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
  pacientes: {
    data: [pacient(1, 'Ana', 30), pacient(2, 'Bia', 41)],
    current_page: 1,
    last_page: 2,
    per_page: 2,
    total: 5,
  },
}

afterEach(() => {
  vi.unstubAllGlobals()
})

it('composes independent grouped dashboard cards and distributions', async () => {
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
  expect(wrapper.findAll('[role="img"]')).toHaveLength(3)
  expect(
    wrapper.get('[aria-label="Ranking por tipo"]').findAll('li'),
  ).toHaveLength(8)
  expect(
    wrapper.get('[aria-label="Pacientes por avaliação"]').text(),
  ).toContain('Flora: 1')
  expect(
    wrapper.findAll('.dashboard-pacient-list-items .panel-item-card'),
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
      data: [pacient(3, 'Caio', 22)],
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
  expect(
    wrapper.get('[aria-label="Pacientes por avaliação"]').text(),
  ).toContain('Ana')

  resolveSecondPage?.({
    ok: true,
    status: 200,
    json: async () => secondPage,
  })
  await flushPromises()

  expect(
    wrapper.get('[aria-label="Pacientes por avaliação"]').text(),
  ).toContain('Caio')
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
                data: [pacient(3, 'Caio', 22)],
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

  expect(
    wrapper.get('[aria-label="Pacientes por avaliação"]').text(),
  ).toContain('Ana')
  expect(wrapper.get('[role="alert"]').text()).toContain(
    'Não foi possível concluir a operação.',
  )

  await wrapper.get('.pagination-feedback-error button').trigger('click')
  await flushPromises()

  expect(
    wrapper.get('[aria-label="Pacientes por avaliação"]').text(),
  ).toContain('Caio')
  expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  wrapper.unmount()
})

it('filters dashboard metrics and patients together by category', async () => {
  const filteredDashboard = {
    ...dashboard,
    total: 2,
    pacientes: {
      ...dashboard.pacientes,
      data: [pacient(4, 'Ana Maria', 28), pacient(5, 'Ana Lima', 34)],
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
  await filterForm.findAll('input[type="checkbox"]')[1].setValue(true)
  await filterForm.trigger('submit')
  await flushPromises()

  const filteredUrl = new URL(fetchMock.mock.calls[1][0], 'http://localhost')
  expect(filteredUrl.searchParams.get('name')).toBe('Ana')
  expect(filteredUrl.searchParams.getAll('tipos[tipo_a][]')).toEqual(['1', '3'])
  expect(wrapper.get('.dashboard-pacient-list-total').text()).toContain(
    '2pacientes cadastrados',
  )
  expect(
    wrapper.get('[aria-label="Pacientes por avaliação"]').text(),
  ).toContain('Ana Maria')
  wrapper.unmount()
})
